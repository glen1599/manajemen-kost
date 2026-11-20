<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur pembayaran: penyewa unggah bukti transfer → admin verifikasi atau tolak.
 * Pembayaran tunai dicatat langsung oleh admin. Setiap pembayaran yang diterima
 * mendapat nomor kuitansi.
 */
class PaymentService
{
    /** Bukti transfer disimpan di disk privat. */
    public const PROOF_DISK = 'local';

    public function __construct(private InvoiceService $invoices) {}

    /**
     * @throws ValidationException
     */
    public function submitProof(Invoice $invoice, User $submitter, UploadedFile $proof, int $amount, CarbonInterface $paidOn, ?string $note = null): Payment
    {
        $this->ensureAcceptsPayment($invoice);
        $this->ensureCoversTotal($invoice, $amount);

        return DB::transaction(function () use ($invoice, $submitter, $proof, $amount, $paidOn, $note) {
            $payment = new Payment([
                'amount' => $amount,
                'method' => PaymentMethod::Transfer,
                'paid_on' => $paidOn,
                'note' => $note,
            ]);
            $payment->invoice()->associate($invoice);
            $payment->forceFill([
                'proof_path' => $proof->store('bukti-bayar', self::PROOF_DISK),
                'status' => PaymentStatus::Menunggu,
                'submitted_by' => $submitter->id,
            ])->save();

            $invoice->forceFill(['status' => InvoiceStatus::MenungguVerifikasi])->save();

            return $payment;
        });
    }

    /**
     * @throws ValidationException
     */
    public function verify(Payment $payment, User $admin): Payment
    {
        if ($payment->status !== PaymentStatus::Menunggu) {
            throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah diproses.']);
        }

        return DB::transaction(function () use ($payment, $admin) {
            $this->accept($payment, $admin);

            return $payment;
        });
    }

    /**
     * @throws ValidationException
     */
    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        if ($payment->status !== PaymentStatus::Menunggu) {
            throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah diproses.']);
        }

        return DB::transaction(function () use ($payment, $admin, $reason) {
            $payment->forceFill([
                'status' => PaymentStatus::Ditolak,
                'reject_reason' => $reason,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ])->save();

            $invoice = $payment->invoice;
            $invoice->forceFill(['status' => $this->invoices->openStatusFor($invoice)])->save();

            return $payment;
        });
    }

    /**
     * Pembayaran tunai yang diterima langsung oleh pemilik.
     *
     * @throws ValidationException
     */
    public function recordCash(Invoice $invoice, User $admin, int $amount, CarbonInterface $paidOn, ?string $note = null): Payment
    {
        if ($invoice->isPaid()) {
            throw ValidationException::withMessages(['invoice' => 'Tagihan ini sudah lunas.']);
        }

        $this->ensureCoversTotal($invoice, $amount);

        return DB::transaction(function () use ($invoice, $admin, $amount, $paidOn, $note) {
            // Bukti transfer yang masih menunggu dianggap tidak dipakai lagi.
            $invoice->payments()->where('status', PaymentStatus::Menunggu)->update([
                'status' => PaymentStatus::Ditolak,
                'reject_reason' => 'Dibayar tunai.',
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $payment = new Payment([
                'amount' => $amount,
                'method' => PaymentMethod::Tunai,
                'paid_on' => $paidOn,
                'note' => $note,
            ]);
            $payment->invoice()->associate($invoice);
            $payment->forceFill(['submitted_by' => $admin->id])->save();

            $this->accept($payment, $admin);

            return $payment;
        });
    }

    /**
     * Nomor kuitansi berurutan per bulan pembayaran, misalnya KWT-202612-0004.
     */
    public function nextReceiptNumber(CarbonInterface $paidOn): string
    {
        $prefix = 'KWT-'.$paidOn->format('Ym').'-';

        $last = Payment::query()->where('receipt_number', 'like', $prefix.'%')->orderByDesc('receipt_number')->value('receipt_number');
        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function accept(Payment $payment, User $admin): void
    {
        $payment->forceFill([
            'status' => PaymentStatus::Diterima,
            'receipt_number' => $this->nextReceiptNumber($payment->paid_on),
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ])->save();

        $payment->invoice->forceFill([
            'status' => InvoiceStatus::Lunas,
            'paid_at' => $payment->paid_on,
        ])->save();
    }

    /**
     * @throws ValidationException
     */
    private function ensureAcceptsPayment(Invoice $invoice): void
    {
        if (! $invoice->acceptsPayment()) {
            throw ValidationException::withMessages([
                'proof' => $invoice->isPaid()
                    ? 'Tagihan ini sudah lunas.'
                    : 'Bukti bayar untuk tagihan ini sedang diverifikasi.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function ensureCoversTotal(Invoice $invoice, int $amount): void
    {
        if ($amount < $invoice->total) {
            throw ValidationException::withMessages([
                'amount' => 'Jumlah bayar kurang dari total tagihan ('.Rupiah::format($invoice->total).').',
            ]);
        }
    }
}
