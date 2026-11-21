<x-layouts.tenant title="Tagihan">
    <h1 class="text-2xl font-extrabold tracking-tight">Tagihan</h1>

    @unless ($hasTenant)
        <x-empty-state icon="receipt" title="Akun belum terhubung ke data penyewa" class="mt-6">
            Hubungi pemilik kost agar akun Anda dihubungkan dengan kontrak sewa.
        </x-empty-state>
    @else
        <section class="mt-6">
            <h2 class="text-sm font-semibold text-ink-soft">Perlu dibayar</h2>
            @if ($unpaid->isEmpty())
                <p class="panel mt-3 flex items-center gap-3 p-5 text-sm"><x-lucide-circle-check class="size-5 text-primary" />Tidak ada tagihan yang perlu dibayar.</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach ($unpaid as $invoice)
                        <li>
                            <a href="{{ route('penyewa.tagihan.show', $invoice) }}" @class([
                                'panel flex items-center justify-between gap-4 p-4 hover:border-ink-soft/40',
                                'border-danger-line' => $invoice->status === \App\Enums\InvoiceStatus::Terlambat,
                            ])>
                                <div>
                                    <p class="font-bold">{{ $invoice->periodLabel() }}</p>
                                    <p class="text-sm text-ink-soft">Jatuh tempo {{ $invoice->due_date->translatedFormat('j F Y') }}</p>
                                    <x-badge :color="$invoice->status->color()" class="mt-2">{{ $invoice->status->label() }}</x-badge>
                                </div>
                                <div class="text-right">
                                    <p class="num text-lg font-extrabold">@rupiah($invoice->total)</p>
                                    <x-lucide-chevron-right class="ml-auto size-5 text-ink-soft" />
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="mt-8">
            <h2 class="text-sm font-semibold text-ink-soft">Riwayat pembayaran</h2>
            @if ($paid->isEmpty())
                <p class="mt-3 text-sm text-ink-soft">Belum ada tagihan yang lunas.</p>
            @else
                <ul class="panel mt-3 divide-y divide-line">
                    @foreach ($paid as $invoice)
                        <li class="flex items-center justify-between gap-3 px-4 py-3.5">
                            <a href="{{ route('penyewa.tagihan.show', $invoice) }}" class="min-w-0">
                                <p class="font-semibold">{{ $invoice->periodLabel() }}</p>
                                <p class="num text-sm text-ink-soft">@rupiah($invoice->total) · lunas {{ $invoice->paid_at?->translatedFormat('j M Y') }}</p>
                            </a>
                            <a href="{{ route('dokumen.kuitansi', $invoice) }}" class="btn btn-ghost btn-sm shrink-0"><x-lucide-download />Kuitansi</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endunless
</x-layouts.tenant>
