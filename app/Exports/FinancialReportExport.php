<?php

namespace App\Exports;

use App\Exports\Sheets\ReportSheet;
use App\Models\Expense;
use App\Models\Invoice;
use App\Support\ReportPeriod;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Laporan keuangan dalam satu berkas Excel dengan beberapa sheet.
 */
class FinancialReportExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $report  Hasil FinancialReportService::build()
     */
    public function __construct(private array $report) {}

    /**
     * @return list<ReportSheet>
     */
    public function sheets(): array
    {
        /** @var ReportPeriod $period */
        $period = $this->report['period'];

        return [
            new ReportSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                ['Periode', $period->label()],
                ['Pemasukan', $this->report['income']],
                ['Pengeluaran', $this->report['expenses']],
                ['Laba bersih', $this->report['net']],
                ['Okupansi (%)', $this->report['occupancy']],
                ['Total tunggakan', $this->report['arrears']->sum('total')],
            ], moneyColumns: ['B']),

            new ReportSheet('Per bulan', ['Bulan', 'Pemasukan', 'Pengeluaran', 'Laba bersih', 'Okupansi (%)'], array_map(
                fn (array $row) => [$row['month']->translatedFormat('F Y'), $row['income'], $row['expenses'], $row['net'], $row['occupancy']],
                $this->report['series'],
            ), moneyColumns: ['B', 'C', 'D']),

            new ReportSheet('Pemasukan', ['Tanggal', 'Sumber', 'Keterangan', 'Nama', 'Jumlah'], $this->report['incomeRows']
                ->map(fn (array $row) => [$row['date']->format('Y-m-d'), $row['source'], $row['description'], $row['name'], $row['amount']])
                ->all(), moneyColumns: ['E']),

            new ReportSheet('Pengeluaran', ['Tanggal', 'Kategori', 'Keterangan', 'Jumlah'], $this->report['expenseRows']
                ->map(fn (Expense $expense) => [$expense->spent_on->format('Y-m-d'), $expense->category->label(), $expense->description, $expense->amount])
                ->all(), moneyColumns: ['D']),

            new ReportSheet('Tunggakan', ['No. tagihan', 'Penyewa', 'Kamar', 'Periode', 'Jatuh tempo', 'Total'], $this->report['arrears']
                ->map(fn (Invoice $invoice) => [
                    $invoice->number,
                    $invoice->contract->tenant->full_name,
                    $invoice->contract->room->name,
                    $invoice->periodLabel(),
                    $invoice->due_date->format('Y-m-d'),
                    $invoice->total,
                ])
                ->all(), moneyColumns: ['F']),
        ];
    }
}
