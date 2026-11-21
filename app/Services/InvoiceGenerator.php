<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InvoiceItemType;
use App\Models\Contract;
use App\Models\Invoice;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Membuat tagihan bulanan untuk kontrak sewa.
 *
 * Setiap kontrak dibagi menjadi periode bulanan sejak tanggal mulai. Tagihan
 * sebuah periode dibuat beberapa hari sebelum jatuh tempo. Satu kontrak hanya
 * punya satu tagihan per periode (dijaga unique index), sehingga generator ini
 * aman dijalankan berkali-kali oleh scheduler.
 */
class InvoiceGenerator
{
    public function __construct(
        private SettingService $settings,
        private InvoiceService $invoices,
    ) {}

    /**
     * Dijalankan scheduler setiap hari.
     *
     * @return int Jumlah tagihan baru
     */
    public function generateDue(?CarbonInterface $today = null): int
    {
        $today = CarbonImmutable::parse($today ?? today());
        $until = $today->addDays($this->settings->int('tagihan_hari_sebelum', 7));
        $created = 0;

        Contract::query()->active()->with(['room', 'invoices'])->each(function (Contract $contract) use ($until, &$created) {
            $created += $this->generateForContract($contract, $until);
        });

        return $created;
    }

    /**
     * Membuat semua tagihan kontrak yang jatuh tempo sampai tanggal tertentu.
     *
     * @return int Jumlah tagihan baru
     */
    public function generateForContract(Contract $contract, CarbonInterface $until): int
    {
        $existing = $contract->invoices()->pluck('period_start')
            ->map(fn ($date) => CarbonImmutable::parse($date)->toDateString())
            ->all();
        $created = 0;

        foreach ($this->periods($contract) as $index => $period) {
            if ($period['due_date']->gt($until)) {
                break;
            }

            if (in_array($period['start']->toDateString(), $existing, true)) {
                continue;
            }

            $this->createInvoice($contract, $index, $period);
            $created++;
        }

        return $created;
    }

    /**
     * Daftar periode bulanan sebuah kontrak.
     *
     * @return list<array{start: CarbonImmutable, end: CarbonImmutable, due_date: CarbonImmutable}>
     */
    public function periods(Contract $contract): array
    {
        $contractStart = CarbonImmutable::parse($contract->start_date);
        $contractEnd = CarbonImmutable::parse($contract->end_date);
        $periods = [];

        for ($month = 0; $month < $contract->duration_months; $month++) {
            $start = $contractStart->addMonthsNoOverflow($month);
            $end = $contractStart->addMonthsNoOverflow($month + 1)->subDay()->min($contractEnd);

            $due = $start->setDay(min($contract->due_day, $start->daysInMonth));
            if ($month === 0 && $due->lt($contractStart)) {
                $due = $contractStart;
            }

            $periods[] = ['start' => $start, 'end' => $end, 'due_date' => $due];
        }

        return $periods;
    }

    /**
     * @param  array{start: CarbonImmutable, end: CarbonImmutable, due_date: CarbonImmutable}  $period
     */
    private function createInvoice(Contract $contract, int $index, array $period): Invoice
    {
        return DB::transaction(function () use ($contract, $index, $period) {
            $invoice = Invoice::create([
                'number' => $this->nextNumber($period['start']),
                'contract_id' => $contract->id,
                'period_start' => $period['start'],
                'period_end' => $period['end'],
                'due_date' => $period['due_date'],
            ]);

            $invoice->items()->create([
                'type' => InvoiceItemType::Sewa,
                'description' => 'Sewa '.$contract->room->name.' '.$period['start']->translatedFormat('F Y'),
                'amount' => $contract->monthly_rent,
            ]);

            // DP booking yang sudah dibayar memotong tagihan pertama.
            if ($index === 0) {
                $booking = $contract->booking()->where('status', BookingStatus::Dikonversi)->first();

                if ($booking?->isDownPaymentPaid() && $booking->dp_amount > 0) {
                    $invoice->items()->create([
                        'type' => InvoiceItemType::Potongan,
                        'description' => "Potongan DP booking {$booking->code}",
                        'amount' => -$booking->dp_amount,
                    ]);
                }
            }

            return $this->invoices->recalculate($invoice);
        });
    }

    /**
     * Nomor tagihan per bulan periode, misalnya INV-202612-0003.
     */
    private function nextNumber(CarbonInterface $periodStart): string
    {
        $prefix = 'INV-'.$periodStart->format('Ym').'-';

        $last = Invoice::query()->where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');
        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
