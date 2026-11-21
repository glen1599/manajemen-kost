@use('App\Enums\InvoiceStatus')

<x-layouts.tenant title="Beranda">
    <p class="text-sm text-ink-soft">Halo,</p>
    <h1 class="text-2xl font-extrabold tracking-tight">{{ $tenant?->full_name ?? auth()->user()->name }}</h1>
    @if ($contract)
        <p class="mt-1 text-sm text-ink-soft">{{ $contract->room->name }} · sewa sampai {{ $contract->end_date->translatedFormat('j F Y') }}</p>
    @endif

    @if ($nextInvoice)
        <a href="{{ route('penyewa.tagihan.show', $nextInvoice) }}" @class([
            'panel mt-6 block p-5',
            'border-danger-line' => $nextInvoice->status === InvoiceStatus::Terlambat,
            'border-warn-line' => $nextInvoice->status !== InvoiceStatus::Terlambat,
        ])>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-sm text-ink-soft">Tagihan {{ $nextInvoice->periodLabel() }}</span>
                @php($days = $nextInvoice->daysUntilDue())
                @if ($nextInvoice->status === InvoiceStatus::MenungguVerifikasi)
                    <x-badge color="yellow">Menunggu verifikasi</x-badge>
                @elseif ($days < 0)
                    <x-badge color="red">Terlambat {{ abs($days) }} hari</x-badge>
                @else
                    <x-badge color="yellow">{{ $days === 0 ? 'Jatuh tempo hari ini' : 'Jatuh tempo '.$days.' hari lagi' }}</x-badge>
                @endif
            </div>
            <p class="num mt-2 text-3xl font-extrabold">@rupiah($nextInvoice->total)</p>
            <p class="mt-1 text-sm text-ink-soft">{{ $nextInvoice->items->map(fn ($item) => $item->type->label().' '.\App\Support\Rupiah::format($item->amount))->when($nextInvoice->late_fee > 0, fn ($parts) => $parts->push('Denda '.\App\Support\Rupiah::format($nextInvoice->late_fee)))->implode(' · ') }}</p>
            @if ($nextInvoice->acceptsPayment())
                <span class="btn btn-primary mt-4 w-full"><x-lucide-upload />Bayar dan unggah bukti</span>
            @endif
        </a>
    @elseif ($tenant)
        <div class="panel mt-6 flex items-center gap-3 p-5">
            <x-lucide-circle-check class="size-6 text-primary" />
            <div>
                <p class="font-bold">Tidak ada tagihan yang perlu dibayar</p>
                <p class="text-sm text-ink-soft">Tagihan berikutnya muncul beberapa hari sebelum jatuh tempo.</p>
            </div>
        </div>
    @else
        <x-empty-state icon="user" title="Akun belum terhubung ke data penyewa" class="mt-6">
            Hubungi pemilik kost agar akun Anda dihubungkan dengan kontrak sewa.
        </x-empty-state>
    @endif

    @if ($openComplaints->isNotEmpty())
        <section class="mt-6">
            <div class="flex items-baseline justify-between">
                <h2 class="text-sm font-semibold text-ink-soft">Keluhan berjalan</h2>
                <a href="{{ route('penyewa.keluhan.index') }}" class="text-sm font-semibold text-primary">Semua</a>
            </div>
            <ul class="panel mt-2 divide-y divide-line text-sm">
                @foreach ($openComplaints as $complaint)
                    <li>
                        <a href="{{ route('penyewa.keluhan.show', $complaint) }}" class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="truncate">{{ $complaint->title }}</span>
                            <x-badge :color="$complaint->status->color()">{{ $complaint->status->label() }}</x-badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($announcements->isNotEmpty())
        <section class="mt-6">
            <div class="flex items-baseline justify-between">
                <h2 class="text-sm font-semibold text-ink-soft">Pengumuman</h2>
                <a href="{{ route('penyewa.pengumuman') }}" class="text-sm font-semibold text-primary">Semua</a>
            </div>
            <ul class="panel mt-2 divide-y divide-line text-sm">
                @foreach ($announcements as $announcement)
                    <li class="px-4 py-3">
                        <p class="font-semibold">{{ $announcement->title }}</p>
                        <p class="mt-0.5 line-clamp-2 text-ink-soft">{{ $announcement->body }}</p>
                        <p class="mt-1 text-xs text-ink-soft">{{ $announcement->published_at->translatedFormat('j M Y') }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-6 grid grid-cols-2 gap-3 text-sm">
        <a href="{{ route('penyewa.kontrak') }}" class="panel flex items-center gap-3 p-4 font-semibold hover:border-ink-soft/40"><x-lucide-file-text class="size-5 text-primary" />Kontrak saya</a>
        <a href="{{ route('penyewa.tagihan.index') }}" class="panel flex items-center gap-3 p-4 font-semibold hover:border-ink-soft/40"><x-lucide-receipt class="size-5 text-primary" />Riwayat & kuitansi</a>
        @can('create', \App\Models\Complaint::class)
            <a href="{{ route('penyewa.keluhan.create') }}" class="panel flex items-center gap-3 p-4 font-semibold hover:border-ink-soft/40"><x-lucide-wrench class="size-5 text-primary" />Ajukan keluhan</a>
        @endcan
        <a href="{{ app(\App\Services\WhatsAppLinkBuilder::class)->toOwner('Halo, saya '.($tenant?->full_name ?? auth()->user()->name).' penghuni '.($contract?->room->name ?? '').'.') }}" target="_blank" rel="noopener" class="panel flex items-center gap-3 p-4 font-semibold hover:border-ink-soft/40"><x-lucide-message-circle class="size-5 text-primary" />Hubungi pemilik</a>
    </div>
</x-layouts.tenant>
