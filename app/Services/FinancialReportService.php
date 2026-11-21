<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Contract;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Angka keuangan kost.
 *
 * Pemasukan tidak dicatat dua kali: dihitung dari pembayaran tagihan yang sudah
 * diterima (menurut tanggal bayar) ditambah DP booking yang sudah dibayar.
 * Laba bersih = pemasukan - pengeluaran.
 */
class FinancialReportService
{
    /**
     * Rincian pemasukan dalam periode, urut tanggal.
     *
     * @return Collection<int, array{date: CarbonInterface, source: string, description: string, name: string, amount: int}>
     */
    public function incomeRows(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $payments = Payment::query()
            ->where('status', PaymentStatus::Diterima)
            ->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])
            ->with(['invoice.contract.tenant', 'invoice.contract.room'])
            ->get()
            ->map(fn (Payment $payment) => [
                'date' => $payment->paid_on,
                'source' => 'Sewa',
                'description' => 'Tagihan '.$payment->invoice->periodLabel().' · '.$payment->invoice->contract->room->name,
                'name' => $payment->invoice->contract->tenant->full_name,
                'amount' => $payment->amount,
            ]);

        $downPayments = Booking::query()
            ->whereNotNull('dp_paid_at')
            ->whereBetween('dp_paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->with('room')
            ->get()
            ->map(fn (Booking $booking) => [
                'date' => $booking->dp_paid_at,
                'source' => 'DP booking',
                'description' => "Booking {$booking->code} · {$booking->room->name}",
                'name' => $booking->name,
                'amount' => (int) $booking->dp_amount,
            ]);

        return $payments->concat($downPayments)->sortBy('date')->values();
    }

    public function totalIncome(CarbonInterface $from, CarbonInterface $to): int
    {
        $payments = (int) Payment::query()
            ->where('status', PaymentStatus::Diterima)
            ->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');

        $downPayments = (int) Booking::query()
            ->whereNotNull('dp_paid_at')
            ->whereBetween('dp_paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->sum('dp_amount');

        return $payments + $downPayments;
    }

    public function totalExpenses(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) Expense::query()->between($from, $to)->sum('amount');
    }

    /**
     * Pengeluaran per kategori, semua kategori tampil walau nol.
     *
     * @return array<string, int>
     */
    public function expensesByCategory(CarbonInterface $from, CarbonInterface $to): array
    {
        $totals = Expense::query()->between($from, $to)
            ->selectRaw('category, sum(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return collect(ExpenseCategory::cases())
            ->mapWithKeys(fn (ExpenseCategory $category) => [$category->value => (int) ($totals[$category->value] ?? 0)])
            ->all();
    }

    /**
     * Tunggakan per tanggal tertentu: tagihan lewat jatuh tempo yang belum dibayar.
     *
     * @return Collection<int, Invoice>
     */
    public function arrears(?CarbonInterface $asOf = null): Collection
    {
        $asOf ??= today();

        return Invoice::query()
            ->overdue()
            ->whereDate('due_date', '<', $asOf)
            ->with(['contract.tenant', 'contract.room'])
            ->orderBy('due_date')
            ->get();
    }

    /**
     * Okupansi bulanan: persentase kamar yang punya kontrak berjalan pada bulan itu.
     * Kamar dihitung terisi bila masa kontraknya beririsan dengan bulan tersebut.
     */
    public function occupancyRate(CarbonInterface $month, ?int $roomCount = null): ?int
    {
        $start = CarbonImmutable::parse($month)->startOfMonth();

        if ($start->isAfter(today())) {
            return null;
        }

        $roomCount ??= Room::count();

        if ($roomCount === 0) {
            return 0;
        }

        $end = $start->endOfMonth();

        $occupied = Contract::query()
            ->whereDate('start_date', '<=', $end)
            ->where(function ($query) use ($start) {
                $query->where(fn ($ended) => $ended->whereNotNull('ended_at')->whereDate('ended_at', '>=', $start))
                    ->orWhere(fn ($running) => $running->whereNull('ended_at')->whereDate('end_date', '>=', $start))
                    // Kontrak aktif yang sudah lewat tanggal akhir tetapi belum diakhiri: penyewa masih tinggal.
                    ->orWhere(fn ($overstay) => $overstay->whereNull('ended_at')->where('status', 'aktif'));
            })
            ->distinct()
            ->count('room_id');

        return (int) round(min($occupied, $roomCount) / $roomCount * 100);
    }

    /**
     * Ringkasan per bulan untuk grafik dan tabel.
     *
     * @return list<array{month: CarbonImmutable, label: string, income: int, expenses: int, net: int, occupancy: ?int}>
     */
    public function monthlySeries(CarbonInterface $firstMonth, int $months): array
    {
        $roomCount = Room::count();
        $series = [];

        for ($i = 0; $i < $months; $i++) {
            $month = CarbonImmutable::parse($firstMonth)->startOfMonth()->addMonths($i);
            $end = $month->endOfMonth();
            $income = $this->totalIncome($month, $end);
            $expenses = $this->totalExpenses($month, $end);

            $series[] = [
                'month' => $month,
                'label' => $month->translatedFormat('M y'),
                'income' => $income,
                'expenses' => $expenses,
                'net' => $income - $expenses,
                'occupancy' => $this->occupancyRate($month, $roomCount),
            ];
        }

        return $series;
    }

    /**
     * Seluruh isi laporan untuk satu periode (dipakai halaman, PDF, dan Excel).
     *
     * @return array{
     *     period: ReportPeriod,
     *     income: int,
     *     expenses: int,
     *     net: int,
     *     occupancy: ?int,
     *     incomeRows: Collection<int, array{date: CarbonInterface, source: string, description: string, name: string, amount: int}>,
     *     expenseRows: Collection<int, Expense>,
     *     expensesByCategory: array<string, int>,
     *     arrears: Collection<int, Invoice>,
     *     series: list<array{month: CarbonImmutable, label: string, income: int, expenses: int, net: int, occupancy: ?int}>
     * }
     */
    public function build(ReportPeriod $period): array
    {
        $income = $this->totalIncome($period->from, $period->to);
        $expenses = $this->totalExpenses($period->from, $period->to);

        // Grafik: 12 bulan dalam tahun yang dipilih, atau 12 bulan terakhir sampai bulan yang dipilih.
        $series = $period->isYearly()
            ? $this->monthlySeries($period->from, 12)
            : $this->monthlySeries($period->from->subMonths(11), 12);

        $occupancy = $period->isYearly()
            ? $this->averageOccupancy($series)
            : $this->occupancyRate($period->from);

        // Tunggakan dihitung sampai akhir periode, tetapi tidak melewati hari ini.
        $arrearsDate = $period->to->min(CarbonImmutable::today()->addDay());

        return [
            'period' => $period,
            'income' => $income,
            'expenses' => $expenses,
            'net' => $income - $expenses,
            'occupancy' => $occupancy,
            'incomeRows' => $this->incomeRows($period->from, $period->to),
            'expenseRows' => Expense::query()->between($period->from, $period->to)->orderBy('spent_on')->get(),
            'expensesByCategory' => $this->expensesByCategory($period->from, $period->to),
            'arrears' => $this->arrears($arrearsDate),
            'series' => $series,
        ];
    }

    /**
     * @param  list<array{occupancy: ?int}>  $series
     */
    private function averageOccupancy(array $series): ?int
    {
        $values = array_filter(array_column($series, 'occupancy'), fn ($value) => $value !== null);

        return $values ? (int) round(array_sum($values) / count($values)) : null;
    }
}
