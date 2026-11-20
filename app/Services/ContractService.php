<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\Room;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan bisnis kontrak sewa: membuat, memperpanjang, dan mengakhiri.
 */
class ContractService
{
    /** Tanggal jatuh tempo dibatasi sampai 28 agar ada di setiap bulan. */
    public const MAX_DUE_DAY = 28;

    public function __construct(private RoomStatusService $roomStatus) {}

    /**
     * @param  array{start_date: string|CarbonInterface, duration_months: int, monthly_rent: int, deposit?: int|null, due_day?: int|null, notes?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function create(Tenant $tenant, Room $room, array $data): Contract
    {
        return DB::transaction(function () use ($tenant, $room, $data) {
            // Kunci baris kamar agar dua admin tidak bisa mengisi kamar yang sama bersamaan.
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);

            if ($room->activeContract()->exists()) {
                throw ValidationException::withMessages([
                    'room_id' => "{$room->name} masih punya kontrak aktif.",
                ]);
            }

            if ($tenant->activeContract()->exists()) {
                throw ValidationException::withMessages([
                    'tenant_id' => "{$tenant->full_name} masih punya kontrak aktif di kamar lain.",
                ]);
            }

            $start = CarbonImmutable::parse($data['start_date'])->startOfDay();
            $months = (int) $data['duration_months'];

            $contract = Contract::create([
                'number' => $this->nextNumber(),
                'tenant_id' => $tenant->id,
                'room_id' => $room->id,
                'start_date' => $start,
                'end_date' => $this->endDate($start, $months),
                'duration_months' => $months,
                'monthly_rent' => (int) $data['monthly_rent'],
                'deposit' => (int) ($data['deposit'] ?? 0),
                'due_day' => $data['due_day'] ?? $this->defaultDueDay($start),
                'status' => ContractStatus::Aktif,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->roomStatus->sync($room);

            return $contract;
        });
    }

    /**
     * Perpanjangan membuat kontrak baru yang dimulai sehari setelah kontrak lama berakhir.
     * Kontrak lama ditandai "diperpanjang" sehingga riwayatnya tetap utuh.
     *
     * @throws ValidationException
     */
    public function extend(Contract $contract, int $months, ?int $monthlyRent = null, ?string $notes = null): Contract
    {
        $this->ensureActive($contract);

        return DB::transaction(function () use ($contract, $months, $monthlyRent, $notes) {
            $start = CarbonImmutable::parse($contract->end_date)->addDay();

            $contract->update(['status' => ContractStatus::Diperpanjang]);

            return Contract::create([
                'number' => $this->nextNumber(),
                'tenant_id' => $contract->tenant_id,
                'room_id' => $contract->room_id,
                'parent_id' => $contract->id,
                'start_date' => $start,
                'end_date' => $this->endDate($start, $months),
                'duration_months' => $months,
                'monthly_rent' => $monthlyRent ?? $contract->monthly_rent,
                'deposit' => $contract->deposit,
                'due_day' => $contract->due_day,
                'status' => ContractStatus::Aktif,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Mengakhiri kontrak (penyewa keluar). Kamar kembali tersedia.
     *
     * @throws ValidationException
     */
    public function end(Contract $contract, string|CarbonInterface $endedAt, ?string $notes = null): Contract
    {
        $this->ensureActive($contract);

        $endedAt = CarbonImmutable::parse($endedAt)->startOfDay();

        if ($endedAt->lt($contract->start_date)) {
            throw ValidationException::withMessages([
                'ended_at' => 'Tanggal keluar tidak boleh sebelum tanggal mulai kontrak.',
            ]);
        }

        return DB::transaction(function () use ($contract, $endedAt, $notes) {
            $contract->update([
                'status' => ContractStatus::Selesai,
                'ended_at' => $endedAt,
                'notes' => $notes ? trim(($contract->notes ? $contract->notes."\n" : '').$notes) : $contract->notes,
            ]);

            $this->roomStatus->sync($contract->room);

            return $contract;
        });
    }

    /**
     * Masa sewa 1 bulan dari 5 Jan berakhir 4 Feb.
     */
    public function endDate(CarbonInterface $start, int $months): CarbonImmutable
    {
        return CarbonImmutable::parse($start)->addMonthsNoOverflow($months)->subDay();
    }

    public function defaultDueDay(CarbonInterface $start): int
    {
        return min($start->day, self::MAX_DUE_DAY);
    }

    /**
     * Nomor kontrak berurutan per bulan, misalnya KTR-202611-0003.
     */
    public function nextNumber(): string
    {
        $prefix = 'KTR-'.now()->format('Ym').'-';

        $last = Contract::query()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('number')
            ->value('number');

        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @throws ValidationException
     */
    private function ensureActive(Contract $contract): void
    {
        if (! $contract->isActive()) {
            throw ValidationException::withMessages([
                'contract' => 'Kontrak ini sudah tidak aktif.',
            ]);
        }
    }
}
