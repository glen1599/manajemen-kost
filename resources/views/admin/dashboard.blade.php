@use('App\Enums\InvoiceStatus')
@php
    $moneyChart = [
        'type' => 'money',
        'labels' => array_column($series, 'label'),
        'series' => [
            ['name' => 'Pemasukan', 'color' => '#0b7a45', 'values' => array_column($series, 'income')],
            ['name' => 'Pengeluaran', 'color' => '#8a6fb0', 'values' => array_column($series, 'expenses')],
        ],
    ];
    $whatsApp = app(\App\Services\WhatsAppLinkBuilder::class);
    $invoiceService = app(\App\Services\InvoiceService::class);
@endphp

<x-layouts.admin title="Dashboard">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h1 class="text-2xl font-extrabold tracking-tight">Ringkasan {{ now()->translatedFormat('F Y') }}</h1>
        <p class="text-sm text-ink-soft">{{ now()->translatedFormat('l, j F Y') }}</p>
    </div>

    {{-- Angka utama: satu baris bersekat --}}
    <section class="mt-6 grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line lg:grid-cols-3" aria-label="Ringkasan">
        <div class="bg-white px-5 py-4">
            <p class="text-sm text-ink-soft">Kamar terisi</p>
            <p class="num mt-1 text-xl font-extrabold">{{ $occupied }} / {{ $rooms->count() }} <span class="text-sm font-semibold text-ink-soft">· {{ $occupancy }}%</span></p>
            <p class="mt-0.5 text-xs text-ink-soft">{{ $available }} kosong{{ $booked ? ', '.$booked.' dipesan' : '' }}</p>
        </div>
        <a href="{{ route('admin.laporan.index') }}" class="bg-white px-5 py-4 hover:bg-mist/60">
            <p class="text-sm text-ink-soft">Pemasukan bulan ini</p>
            <p class="num mt-1 text-xl font-extrabold">@rupiah($incomeThisMonth)</p>
            <p class="num mt-0.5 text-xs text-ink-soft">Pengeluaran @rupiah($expensesThisMonth)</p>
        </a>
        <a href="{{ route('admin.tagihan.index', ['status' => 'terlambat']) }}" class="bg-white px-5 py-4 hover:bg-mist/60">
            <p class="text-sm text-ink-soft">Total tunggakan</p>
            <p @class(['num mt-1 text-xl font-extrabold', 'text-danger' => $arrearsTotal > 0])>@rupiah($arrearsTotal)</p>
            <p class="mt-0.5 text-xs text-ink-soft">{{ $arrearsCount }} tagihan lewat jatuh tempo</p>
        </a>
        <a href="{{ route('admin.booking.index') }}" class="bg-white px-5 py-4 hover:bg-mist/60">
            <p class="text-sm text-ink-soft">Booking baru</p>
            <p @class(['num mt-1 text-xl font-extrabold', 'text-warn' => $newBookings > 0])>{{ $newBookings }}</p>
            <p class="mt-0.5 text-xs text-ink-soft">menunggu ditanggapi</p>
        </a>
        <a href="{{ route('admin.tagihan.index', ['status' => 'verifikasi']) }}" class="bg-white px-5 py-4 hover:bg-mist/60">
            <p class="text-sm text-ink-soft">Bukti bayar</p>
            @php($pending = $actionInvoices->where('status', InvoiceStatus::MenungguVerifikasi)->count())
            <p @class(['num mt-1 text-xl font-extrabold', 'text-warn' => $pending > 0])>{{ $pending }}</p>
            <p class="mt-0.5 text-xs text-ink-soft">perlu diverifikasi</p>
        </a>
        <a href="{{ route('admin.keluhan.index') }}" class="bg-white px-5 py-4 hover:bg-mist/60">
            <p class="text-sm text-ink-soft">Keluhan terbuka</p>
            <p @class(['num mt-1 text-xl font-extrabold', 'text-danger' => $openComplaints > 0])>{{ $openComplaints }}</p>
            <p class="mt-0.5 text-xs text-ink-soft">belum selesai ditangani</p>
        </a>
    </section>

    <section class="panel mt-6 p-4 sm:p-5">
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="font-bold">Papan pintu</h2>
            <a href="{{ route('admin.kamar.index') }}" class="text-sm font-semibold text-primary">Kelola kamar</a>
        </div>
        @if ($rooms->isEmpty())
            <p class="text-sm text-ink-soft">Belum ada kamar.</p>
        @else
            <x-room-board :rooms="$rooms" :show-occupant="true" link-to="admin.kamar.show" />
        @endif
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        {{-- Tagihan yang perlu ditindaklanjuti --}}
        <section class="panel min-w-0">
            <div class="flex items-baseline justify-between gap-2 border-b border-line px-5 py-4">
                <h2 class="font-bold">Tagihan perlu ditindaklanjuti</h2>
                <a href="{{ route('admin.tagihan.index') }}" class="text-sm font-semibold text-primary">Semua tagihan</a>
            </div>
            @if ($actionInvoices->isEmpty())
                <p class="flex items-center gap-2 px-5 py-6 text-sm text-ink-soft"><x-lucide-circle-check class="size-5 text-primary" />Tidak ada tagihan yang jatuh tempo dalam 7 hari.</p>
            @else
                <ul class="divide-y divide-line text-sm">
                    @foreach ($actionInvoices as $invoice)
                        @php($days = $invoice->daysUntilDue())
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3">
                            <a href="{{ route('admin.tagihan.show', $invoice) }}" class="min-w-0 flex-1">
                                <p class="font-semibold">{{ $invoice->contract->tenant->full_name }} <span class="font-normal text-ink-soft">· {{ $invoice->contract->room->name }}</span></p>
                                <p class="text-ink-soft">
                                    {{ $invoice->periodLabel() }} ·
                                    @if ($days < 0)
                                        <span class="font-semibold text-danger">lewat {{ abs($days) }} hari</span>
                                    @elseif ($days === 0)
                                        <span class="font-semibold text-warn">jatuh tempo hari ini</span>
                                    @else
                                        jatuh tempo {{ $invoice->due_date->translatedFormat('j M') }}
                                    @endif
                                </p>
                            </a>
                            <span class="num font-semibold">@rupiah($invoice->total)</span>
                            @if ($invoice->status === InvoiceStatus::MenungguVerifikasi)
                                <a href="{{ route('admin.tagihan.show', $invoice) }}" class="btn btn-outline btn-sm">Periksa bukti</a>
                            @else
                                <a href="{{ $whatsApp->link($invoice->contract->tenant->phone, $invoiceService->reminderMessage($invoice)) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><x-lucide-message-circle />Ingatkan</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="min-w-0 space-y-6">
            <section class="panel p-5">
                <div class="flex items-baseline justify-between gap-2">
                    <h2 class="font-bold">6 bulan terakhir</h2>
                    <a href="{{ route('admin.laporan.index') }}" class="text-sm font-semibold text-primary">Laporan</a>
                </div>
                <div class="mt-3 h-52">
                    <canvas data-chart='@json($moneyChart)' role="img" aria-label="Grafik pemasukan dan pengeluaran 6 bulan terakhir. Angka lengkap ada di halaman Laporan."></canvas>
                </div>
            </section>

            <section class="panel">
                <h2 class="border-b border-line px-5 py-4 font-bold">Kontrak berakhir dalam 30 hari</h2>
                @if ($endingSoon->isEmpty())
                    <p class="px-5 py-6 text-sm text-ink-soft">Tidak ada kontrak yang segera berakhir.</p>
                @else
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($endingSoon as $contract)
                            <li>
                                <a href="{{ route('admin.kontrak.show', $contract) }}" class="flex items-center justify-between gap-2 px-5 py-3 hover:bg-mist/60">
                                    <div>
                                        <p class="font-semibold">{{ $contract->tenant->full_name }} <span class="font-normal text-ink-soft">· {{ $contract->room->name }}</span></p>
                                        <p class="text-ink-soft">Berakhir {{ $contract->end_date->translatedFormat('j F Y') }}</p>
                                    </div>
                                    @if ($contract->isOverdueForRenewal())
                                        <x-badge color="red">Lewat masa sewa</x-badge>
                                    @else
                                        <x-badge color="yellow">{{ $contract->daysUntilEnd() }} hari lagi</x-badge>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
