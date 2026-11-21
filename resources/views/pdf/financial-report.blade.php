@use('App\Enums\ExpenseCategory')
@use('App\Support\Rupiah')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan keuangan {{ $period->label() }}</title>
    <style>
        @page { margin: 32px 36px; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #18201c; font-size: 10px; line-height: 1.45; }
        h1 { font-size: 17px; margin: 0; }
        h2 { font-size: 12px; margin: 18px 0 6px; }
        .muted { color: #56615b; }
        .head { border-bottom: 2px solid #0b7a45; padding-bottom: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; color: #56615b; font-weight: bold; border-bottom: 1px solid #e3e8e5; padding: 5px 4px; }
        td { border-bottom: 1px solid #eef1ef; padding: 5px 4px; }
        .right, th.right { text-align: right; }
        .summary td { border: 1px solid #e3e8e5; padding: 8px; width: 20%; vertical-align: top; }
        .summary .value { font-size: 13px; font-weight: bold; }
        .neg { color: #b42318; }
        .total td { font-weight: bold; border-bottom: 0; }
    </style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td style="border: 0; padding: 0;">
                    <h1>Laporan keuangan</h1>
                    <div class="muted">{{ $settings['nama'] }} · {{ $period->label() }}</div>
                </td>
                <td style="border: 0; padding: 0;" class="right muted">Dicetak {{ now()->translatedFormat('j F Y, H.i') }}</td>
            </tr>
        </table>
    </div>

    <table class="summary">
        <tr>
            <td><div class="muted">Pemasukan</div><div class="value">{{ Rupiah::format($income) }}</div></td>
            <td><div class="muted">Pengeluaran</div><div class="value">{{ Rupiah::format($expenses) }}</div></td>
            <td><div class="muted">Laba bersih</div><div class="value {{ $net < 0 ? 'neg' : '' }}">{{ Rupiah::format($net) }}</div></td>
            <td><div class="muted">{{ $period->isYearly() ? 'Rata-rata okupansi' : 'Okupansi' }}</div><div class="value">{{ $occupancy === null ? '–' : $occupancy.'%' }}</div></td>
            <td><div class="muted">Tunggakan saat ini</div><div class="value {{ $arrears->sum('total') > 0 ? 'neg' : '' }}">{{ Rupiah::format($arrears->sum('total')) }}</div></td>
        </tr>
    </table>

    <h2>Per bulan</h2>
    <table>
        <thead><tr><th>Bulan</th><th class="right">Pemasukan</th><th class="right">Pengeluaran</th><th class="right">Laba bersih</th><th class="right">Okupansi</th></tr></thead>
        <tbody>
            @foreach ($series as $row)
                <tr>
                    <td>{{ $row['month']->translatedFormat('F Y') }}</td>
                    <td class="right">{{ Rupiah::format($row['income']) }}</td>
                    <td class="right">{{ Rupiah::format($row['expenses']) }}</td>
                    <td class="right {{ $row['net'] < 0 ? 'neg' : '' }}">{{ Rupiah::format($row['net']) }}</td>
                    <td class="right">{{ $row['occupancy'] === null ? '–' : $row['occupancy'].'%' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Pengeluaran per kategori · {{ $period->label() }}</h2>
    <table>
        <tbody>
            @foreach (ExpenseCategory::cases() as $category)
                <tr><td>{{ $category->label() }}</td><td class="right">{{ Rupiah::format($expensesByCategory[$category->value]) }}</td></tr>
            @endforeach
            <tr class="total"><td>Total</td><td class="right">{{ Rupiah::format($expenses) }}</td></tr>
        </tbody>
    </table>

    <h2>Tunggakan</h2>
    @if ($arrears->isEmpty())
        <p class="muted">Tidak ada tunggakan.</p>
    @else
        <table>
            <thead><tr><th>Penyewa</th><th>Kamar</th><th>Periode</th><th>Jatuh tempo</th><th class="right">Total</th></tr></thead>
            <tbody>
                @foreach ($arrears as $invoice)
                    <tr>
                        <td>{{ $invoice->contract->tenant->full_name }}</td>
                        <td>{{ $invoice->contract->room->name }}</td>
                        <td>{{ $invoice->periodLabel() }}</td>
                        <td>{{ $invoice->due_date->translatedFormat('j M Y') }}</td>
                        <td class="right">{{ Rupiah::format($invoice->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Rincian pemasukan · {{ $period->label() }}</h2>
    @if ($incomeRows->isEmpty())
        <p class="muted">Belum ada pemasukan.</p>
    @else
        <table>
            <thead><tr><th>Tanggal</th><th>Dari</th><th>Keterangan</th><th class="right">Jumlah</th></tr></thead>
            <tbody>
                @foreach ($incomeRows as $row)
                    <tr>
                        <td>{{ $row['date']->translatedFormat('j M Y') }}</td>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ $row['source'] }} · {{ $row['description'] }}</td>
                        <td class="right">{{ Rupiah::format($row['amount']) }}</td>
                    </tr>
                @endforeach
                <tr class="total"><td colspan="3">Total</td><td class="right">{{ Rupiah::format($income) }}</td></tr>
            </tbody>
        </table>
    @endif
</body>
</html>
