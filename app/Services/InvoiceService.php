<?php

namespace App\Services;

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rincian biaya, total, status keterlambatan, dan pesan pengingat tagihan.
 */
class InvoiceService
{
    public function __construct(private LateFeeCalculator $lateFees) {}

    /**
     * @throws ValidationException
     */
    public function addItem(Invoice $invoice, InvoiceItemType $type, string $description, int $amount): InvoiceItem
    {
        $this->ensureEditable($invoice);

        if ($type === InvoiceItemType::Sewa) {
            throw ValidationException::withMessages(['type' => 'Komponen sewa dibuat otomatis.']);
        }

        // Potongan selalu disimpan sebagai angka negatif.
        $amount = $type === InvoiceItemType::Potongan ? -abs($amount) : abs($amount);

        return DB::transaction(function () use ($invoice, $type, $description, $amount) {
            $item = $invoice->items()->create(compact('type', 'description', 'amount'));
            $this->recalculate($invoice);

            return $item;
        });
    }

    /**
     * @throws ValidationException
     */
    public function removeItem(InvoiceItem $item): void
    {
        $this->ensureEditable($item->invoice);

        if ($item->type === InvoiceItemType::Sewa) {
            throw ValidationException::withMessages(['item' => 'Komponen sewa tidak bisa dihapus.']);
        }

        DB::transaction(function () use ($item) {
            $invoice = $item->invoice;
            $item->delete();
            $this->recalculate($invoice);
        });
    }

    public function recalculate(Invoice $invoice): Invoice
    {
        $subtotal = (int) $invoice->items()->sum('amount');

        $invoice->forceFill([
            'subtotal' => $subtotal,
            'total' => max(0, $subtotal + $invoice->late_fee),
        ])->save();

        return $invoice;
    }

    /**
     * Menandai tagihan yang lewat jatuh tempo sebagai terlambat dan memperbarui dendanya.
     * Tagihan yang sedang menunggu verifikasi tidak diubah statusnya, tetapi dendanya
     * dibekukan pada hari bukti diunggah.
     *
     * @return int Jumlah tagihan yang diperbarui
     */
    public function refreshOverdue(?CarbonInterface $today = null): int
    {
        $today ??= today();
        $updated = 0;

        Invoice::query()
            ->whereIn('status', [InvoiceStatus::BelumBayar, InvoiceStatus::Terlambat])
            ->whereDate('due_date', '<', $today)
            ->each(function (Invoice $invoice) use ($today, &$updated) {
                $invoice->status = InvoiceStatus::Terlambat;
                $invoice->late_fee = $this->lateFees->calculate($invoice, $today);

                if ($invoice->isDirty()) {
                    $this->recalculate($invoice);
                    $updated++;
                }
            });

        return $updated;
    }

    /**
     * Status yang tepat untuk tagihan yang belum lunas, mis. setelah bukti bayar ditolak.
     */
    public function openStatusFor(Invoice $invoice, ?CarbonInterface $today = null): InvoiceStatus
    {
        return $invoice->due_date->lt(($today ?? today())->copy()->startOfDay())
            ? InvoiceStatus::Terlambat
            : InvoiceStatus::BelumBayar;
    }

    /**
     * Pesan WhatsApp pengingat tagihan yang sudah terisi.
     */
    public function reminderMessage(Invoice $invoice): string
    {
        $invoice->loadMissing(['contract.tenant', 'contract.room', 'items']);
        $tenant = $invoice->contract->tenant;
        $settings = app(SettingService::class);

        $lines = $invoice->items->map(fn (InvoiceItem $item) => "- {$item->description}: ".Rupiah::format($item->amount));
        if ($invoice->late_fee > 0) {
            $lines->push('- Denda keterlambatan: '.Rupiah::format($invoice->late_fee));
        }

        $opening = $invoice->status === InvoiceStatus::Terlambat
            ? 'tagihan berikut sudah melewati jatuh tempo'
            : 'berikut tagihan sewa bulan ini';

        $message = "Halo {$tenant->full_name}, {$opening}:\n\n"
            ."Tagihan {$invoice->number} ({$invoice->periodLabel()})\n"
            .$lines->implode("\n")."\n"
            .'Total: '.Rupiah::format($invoice->total)."\n"
            .'Jatuh tempo: '.$invoice->due_date->translatedFormat('j F Y')."\n";

        if ($settings->get('bank_nomor')) {
            $message .= "\nTransfer ke {$settings->get('bank_nama')} {$settings->get('bank_nomor')} a.n. {$settings->get('bank_atas_nama')}.";
        }

        $message .= "\nBukti transfer bisa diunggah di ".route('login').'. Terima kasih.'."\n\n".$settings->get('nama');

        return $message;
    }

    /**
     * @throws ValidationException
     */
    private function ensureEditable(Invoice $invoice): void
    {
        if ($invoice->isPaid()) {
            throw ValidationException::withMessages(['invoice' => 'Tagihan yang sudah lunas tidak bisa diubah.']);
        }
    }
}
