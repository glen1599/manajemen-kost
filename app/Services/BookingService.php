<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Contract;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur booking: diajukan calon penyewa → diterima/ditolak pemilik →
 * DP dicatat → dikonversi menjadi penyewa + kontrak sewa.
 */
class BookingService
{
    public function __construct(
        private RoomStatusService $roomStatus,
        private ContractService $contracts,
    ) {}

    /**
     * Booking baru dari formulir publik. Hanya kamar berstatus tersedia yang bisa dipesan.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function submit(array $data): Booking
    {
        $room = Room::findOrFail($data['room_id']);

        if ($room->status !== RoomStatus::Tersedia) {
            throw ValidationException::withMessages([
                'room_id' => "{$room->name} sedang {$room->status->label()}. Silakan pilih kamar lain.",
            ]);
        }

        $booking = new Booking($data);
        $booking->code = $this->nextCode();
        $booking->save();

        return $booking;
    }

    /**
     * Pemilik menerima booking. Kamar ditahan (dipesan) sampai booking dikonversi atau dibatalkan.
     *
     * @throws ValidationException
     */
    public function accept(Booking $booking, User $admin, ?int $downPayment = null, ?CarbonInterface $deadline = null, ?string $note = null): Booking
    {
        $this->ensureStatus($booking, BookingStatus::Baru);

        return DB::transaction(function () use ($booking, $admin, $downPayment, $deadline, $note) {
            $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);

            if ($room->status !== RoomStatus::Tersedia) {
                throw ValidationException::withMessages([
                    'booking' => "{$room->name} sedang {$room->status->label()}, booking ini tidak bisa diterima.",
                ]);
            }

            $booking->forceFill([
                'status' => BookingStatus::Diterima,
                'dp_amount' => $downPayment,
                'dp_deadline' => $deadline,
                'admin_note' => $note,
                'handled_by' => $admin->id,
                'handled_at' => now(),
            ])->save();

            $this->roomStatus->sync($room);

            return $booking;
        });
    }

    /**
     * @throws ValidationException
     */
    public function recordDownPayment(Booking $booking, int $amount, CarbonInterface $paidAt): Booking
    {
        $this->ensureStatus($booking, BookingStatus::Diterima);

        $booking->forceFill(['dp_amount' => $amount, 'dp_paid_at' => $paidAt])->save();

        return $booking;
    }

    /**
     * @throws ValidationException
     */
    public function reject(Booking $booking, User $admin, string $reason): Booking
    {
        $this->ensureStatus($booking, BookingStatus::Baru);

        return $this->close($booking, BookingStatus::Ditolak, $admin, $reason);
    }

    /**
     * Membatalkan booking yang sudah diterima, misalnya karena DP tidak dibayar. Kamar kembali tersedia.
     *
     * @throws ValidationException
     */
    public function cancel(Booking $booking, User $admin, string $reason): Booking
    {
        $this->ensureStatus($booking, BookingStatus::Baru, BookingStatus::Diterima);

        return $this->close($booking, BookingStatus::Batal, $admin, $reason);
    }

    /**
     * Mengubah booking yang diterima menjadi data penyewa dan kontrak sewa.
     *
     * @param  array{start_date: string, duration_months: int, monthly_rent: int, deposit?: int|null, due_day?: int|null, nik?: string|null}  $contractData
     *
     * @throws ValidationException
     */
    public function convert(Booking $booking, array $contractData): Contract
    {
        $this->ensureStatus($booking, BookingStatus::Diterima);

        return DB::transaction(function () use ($booking, $contractData) {
            $tenant = Tenant::create([
                'full_name' => $booking->name,
                'nik' => $contractData['nik'] ?? null,
                'phone' => $booking->phone,
                'email' => $booking->email,
                'gender' => $booking->gender,
                'occupation' => $booking->occupation,
            ]);

            $notes = "Dari booking {$booking->code}.";
            if ($booking->isDownPaymentPaid()) {
                $notes .= ' DP '.Rupiah::format($booking->dp_amount).' dibayar '.$booking->dp_paid_at->translatedFormat('j F Y').'.';
            }

            $contract = $this->contracts->create($tenant, $booking->room, [
                ...$contractData,
                'notes' => $notes,
            ]);

            $booking->forceFill([
                'status' => BookingStatus::Dikonversi,
                'contract_id' => $contract->id,
            ])->save();

            $this->roomStatus->sync($booking->room);

            return $contract;
        });
    }

    /**
     * Pesan WhatsApp siap kirim dari pemilik ke calon penyewa, sesuai status booking.
     */
    public function applicantMessage(Booking $booking): string
    {
        $greeting = "Halo {$booking->name}, kami dari ".kost('nama').". Terima kasih sudah booking {$booking->room->name} (kode {$booking->code}).";

        if ($booking->status === BookingStatus::Diterima) {
            $message = $greeting.' Booking Anda kami terima.';

            if ($booking->dp_amount && ! $booking->isDownPaymentPaid()) {
                $message .= ' Mohon bayar DP '.Rupiah::format($booking->dp_amount)
                    .($booking->dp_deadline ? ' paling lambat '.$booking->dp_deadline->translatedFormat('j F Y') : '').'.';
            }

            return $message;
        }

        return $greeting.($booking->survey_at
            ? ' Kami ingin mengonfirmasi jadwal survei '.$booking->survey_at->translatedFormat('l, j F Y').' pukul '.$booking->survey_at->format('H.i').'.'
            : ' Kapan Anda bisa datang untuk survei kamar?');
    }

    /**
     * Mencocokkan kode booking dengan nomor HP pemesan (untuk cek status publik).
     */
    public function findForApplicant(string $code, string $phone): ?Booking
    {
        $booking = Booking::query()->where('code', strtoupper(trim($code)))->first();

        if (! $booking) {
            return null;
        }

        $whatsApp = app(WhatsAppLinkBuilder::class);

        return hash_equals($whatsApp->normalizeNumber($booking->phone), $whatsApp->normalizeNumber($phone))
            ? $booking
            : null;
    }

    /**
     * Kode booking berurutan per bulan, misalnya BK-2611-0007.
     */
    public function nextCode(): string
    {
        $prefix = 'BK-'.now()->format('ym').'-';

        $last = Booking::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function close(Booking $booking, BookingStatus $status, User $admin, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $status, $admin, $reason) {
            $booking->forceFill([
                'status' => $status,
                'admin_note' => $reason,
                'handled_by' => $admin->id,
                'handled_at' => now(),
            ])->save();

            $this->roomStatus->sync($booking->room);

            return $booking;
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureStatus(Booking $booking, BookingStatus ...$allowed): void
    {
        if (! in_array($booking->status, $allowed, true)) {
            throw ValidationException::withMessages([
                'booking' => "Booking ini sudah berstatus \"{$booking->status->label()}\".",
            ]);
        }
    }
}
