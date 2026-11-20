@use('App\Enums\InvoiceStatus')
@use('App\Enums\PaymentStatus')
@php($lastRejected = $invoice->payments->first(fn ($payment) => $payment->status === PaymentStatus::Ditolak))

<x-layouts.tenant :title="'Tagihan '.$invoice->periodLabel()">
    <a href="{{ route('penyewa.tagihan.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-soft hover:text-primary"><x-lucide-arrow-left class="size-4" />Semua tagihan</a>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">Tagihan {{ $invoice->periodLabel() }}</h1>
            <p class="text-sm text-ink-soft">{{ $invoice->contract->room->name }} · {{ $invoice->number }}</p>
        </div>
        <x-badge :color="$invoice->status->color()">{{ $invoice->status->label() }}</x-badge>
    </div>

    @foreach (['proof', 'amount'] as $key)
        @error($key)<div class="mt-5 rounded-xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger" role="alert">{{ $message }}</div>@enderror
    @endforeach

    <section class="panel mt-6">
        <ul class="divide-y divide-line text-sm">
            @foreach ($invoice->items as $item)
                <li class="flex justify-between gap-4 px-4 py-3">
                    <span>{{ $item->description }}</span>
                    <span @class(['num', 'text-primary' => $item->amount < 0])>@rupiah($item->amount)</span>
                </li>
            @endforeach
            @if ($invoice->late_fee > 0)
                <li class="flex justify-between gap-4 px-4 py-3 text-danger"><span>Denda keterlambatan</span><span class="num">@rupiah($invoice->late_fee)</span></li>
            @endif
        </ul>
        <div class="flex items-baseline justify-between gap-4 border-t border-line bg-mist px-4 py-4">
            <span class="font-bold">Total</span>
            <span class="num text-2xl font-extrabold">@rupiah($invoice->total)</span>
        </div>
        <p class="px-4 py-3 text-sm text-ink-soft">
            Jatuh tempo <strong class="text-ink">{{ $invoice->due_date->translatedFormat('l, j F Y') }}</strong>
            @if ($lateFeeRule && ! $invoice->isPaid())
                <br>{{ $lateFeeRule }}
            @endif
        </p>
    </section>

    @if ($invoice->isPaid())
        <section class="mt-6 rounded-xl border border-primary-line bg-primary-soft p-5">
            <p class="flex items-center gap-2 font-bold text-primary"><x-lucide-circle-check class="size-5" />Lunas {{ $invoice->paid_at?->translatedFormat('j F Y') }}</p>
            <a href="{{ route('dokumen.kuitansi', $invoice) }}" class="btn btn-primary mt-4 w-full sm:w-auto"><x-lucide-download />Unduh kuitansi PDF</a>
        </section>
    @elseif ($invoice->status === InvoiceStatus::MenungguVerifikasi)
        <section class="mt-6 rounded-xl border border-warn-line bg-warn-soft p-5 text-sm">
            <p class="font-bold text-warn">Bukti transfer sedang diverifikasi</p>
            <p class="mt-1">Pemilik kost akan memeriksa bukti Anda. Status berubah menjadi lunas setelah diverifikasi.</p>
        </section>
    @else
        @if ($bank['nomor'])
            <section class="mt-6 panel p-5 text-sm" x-data="{ copied: false }">
                <p class="text-ink-soft">Transfer ke</p>
                <p class="mt-1 font-bold">{{ $bank['nama'] }}</p>
                <div class="mt-1 flex items-center gap-3">
                    <p class="num text-xl font-extrabold tracking-wide">{{ $bank['nomor'] }}</p>
                    <button type="button" class="btn btn-ghost btn-sm" @click="navigator.clipboard.writeText(@js($bank['nomor'])); copied = true; setTimeout(() => copied = false, 2000)">
                        <x-lucide-copy /><span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                    </button>
                </div>
                <p class="text-ink-soft">a.n. {{ $bank['atas_nama'] }}</p>
            </section>
        @endif

        @if ($lastRejected)
            <p class="mt-6 rounded-xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger">
                Bukti sebelumnya ditolak: {{ $lastRejected->reject_reason }}. Silakan unggah ulang.
            </p>
        @endif

        <form method="POST" action="{{ route('penyewa.tagihan.bayar', $invoice) }}" enctype="multipart/form-data" class="panel mt-6 space-y-5 p-5">
            @csrf
            <h2 class="text-lg font-bold">Unggah bukti transfer</h2>
            <x-input type="file" name="proof" label="Foto atau PDF bukti transfer" required accept="image/jpeg,image/png,image/webp,application/pdf"
                     help="JPG, PNG, WebP, atau PDF. Maksimal 4 MB." />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="amount" label="Jumlah transfer" prefix="Rp" inputmode="numeric" class="num" required :value="\App\Support\Rupiah::input($invoice->total)" />
                <x-input name="paid_on" label="Tanggal transfer" type="date" required :value="today()->toDateString()" :max="today()->toDateString()" />
            </div>
            <x-input name="note" label="Catatan (opsional)" placeholder="Misalnya: transfer dari rekening atas nama orang tua" />
            <button type="submit" class="btn btn-primary w-full"><x-lucide-upload />Kirim bukti transfer</button>
        </form>
    @endif
</x-layouts.tenant>
