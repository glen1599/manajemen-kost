<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $payment?->receipt_number ?? $invoice->number }}</title>
    <style>
        @page { margin: 28px 34px; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #18201c; font-size: 11px; line-height: 1.45; }
        .muted { color: #56615b; }
        .head { border-bottom: 2px solid #0b7a45; padding-bottom: 10px; margin-bottom: 14px; }
        .head td { vertical-align: top; }
        .brand { font-size: 16px; font-weight: bold; }
        .title { font-size: 18px; font-weight: bold; color: #0b7a45; text-align: right; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 2px 0; }
        .items { margin-top: 12px; }
        .items th { text-align: left; font-weight: bold; color: #56615b; border-bottom: 1px solid #e3e8e5; padding: 6px 0; }
        .items td { border-bottom: 1px solid #e3e8e5; padding: 6px 0; }
        .right, .items th.right { text-align: right; }
        .total td { font-size: 13px; font-weight: bold; border-bottom: 0; padding-top: 8px; }
        .stamp { display: inline-block; border: 2px solid #0b7a45; color: #0b7a45; font-weight: bold; padding: 4px 12px; letter-spacing: 1px; }
        .foot { margin-top: 16px; }
        .foot td { vertical-align: bottom; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <div class="brand">{{ $settings['nama'] }}</div>
                <div class="muted">{{ $settings['alamat'] }}</div>
                <div class="muted">WhatsApp {{ $settings['whatsapp'] }}</div>
            </td>
            <td class="title">KUITANSI<br><span class="muted" style="font-size: 11px; font-weight: normal;">{{ $payment?->receipt_number }}</span></td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td style="width: 50%;">
                <div class="muted">Diterima dari</div>
                <strong>{{ $invoice->contract->tenant->full_name }}</strong><br>
                {{ $invoice->contract->room->name }}
            </td>
            <td style="width: 50%;" class="right">
                <div class="muted">Untuk tagihan</div>
                <strong>{{ $invoice->number }}</strong><br>
                Periode {{ $invoice->periodLabel() }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr><th>Keterangan</th><th class="right">Jumlah</th></tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr><td>{{ $item->description }}</td><td class="right">{{ \App\Support\Rupiah::format($item->amount) }}</td></tr>
            @endforeach
            @if ($invoice->late_fee > 0)
                <tr><td>Denda keterlambatan</td><td class="right">{{ \App\Support\Rupiah::format($invoice->late_fee) }}</td></tr>
            @endif
            <tr class="total"><td>Total dibayar</td><td class="right">{{ \App\Support\Rupiah::format($payment?->amount ?? $invoice->total) }}</td></tr>
        </tbody>
    </table>

    <table class="foot">
        <tr>
            <td>
                <span class="stamp">LUNAS</span><br><br>
                <span class="muted">
                    Dibayar{{ $payment ? ' lewat '.strtolower($payment->method->label()) : '' }} pada {{ ($payment?->paid_on ?? $invoice->paid_at)?->translatedFormat('j F Y') }}.
                </span>
            </td>
            <td class="right">
                <div class="muted">Diverifikasi oleh</div>
                <strong>{{ $payment?->verifier?->name ?? $settings['nama'] }}</strong><br>
                <span class="muted">{{ $payment?->verified_at?->translatedFormat('j F Y, H.i') }}</span>
            </td>
        </tr>
    </table>

    <p class="muted" style="margin-top: 14px; font-size: 9px;">Kuitansi ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan.</p>
</body>
</html>
