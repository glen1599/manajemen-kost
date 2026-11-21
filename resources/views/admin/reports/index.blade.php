@use('App\Enums\ExpenseCategory')
@php
    $moneyChart = [
        'type' => 'money',
        'labels' => array_column($series, 'label'),
        'series' => [
            ['name' => 'Pemasukan', 'color' => '#0b7a45', 'values' => array_column($series, 'income')],
            ['name' => 'Pengeluaran', 'color' => '#8a6fb0', 'values' => array_column($series, 'expenses')],
        ],
    ];
    $occupancyChart = [
        'type' => 'percent',
        'labels' => array_column($series, 'label'),
        'series' => [['name' => 'Okupansi', 'color' => '#0b7a45', 'values' => array_column($series, 'occupancy')]],
    ];
    $maxCategory = max(1, ...array_values($expensesByCategory));
    $arrearsTotal = $arrears->sum('total');
@endphp

<x-layouts.admin title="Laporan keuangan">
    <x-page-header title="Laporan keuangan" :description="$period->label()">
        <x-slot:actions>
            <a href="{{ route('admin.laporan.pdf', $period->query()) }}" class="btn btn-outline"><x-lucide-file-down />PDF</a>
            <a href="{{ route('admin.laporan.excel', $period->query()) }}" class="btn btn-outline"><x-lucide-file-spreadsheet />Excel</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Pilihan periode: satu baris di atas semua angka --}}
    <form method="GET" class="mb-6 flex flex-wrap items-center gap-3" x-data="{ type: @js($period->type) }">
        <div class="flex gap-1 rounded-[10px] bg-mist p-1 text-sm" role="radiogroup" aria-label="Jenis laporan">
            @foreach (['bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'] as $value => $label)
                <label class="cursor-pointer rounded-lg px-3 py-1.5 font-semibold" :class="type === '{{ $value }}' ? 'bg-white shadow-soft' : 'text-ink-soft'">
                    <input type="radio" name="periode" value="{{ $value }}" x-model="type" class="sr-only" @change="$nextTick(() => $el.form.requestSubmit())">{{ $label }}
                </label>
            @endforeach
        </div>
        <template x-if="type === 'bulanan'">
            <input type="month" name="bulan" value="{{ $period->from->format('Y-m') }}" class="input h-9 w-auto text-sm" aria-label="Bulan" onchange="this.form.submit()">
        </template>
        <template x-if="type === 'tahunan'">
            <select name="tahun" class="input select h-9 w-auto text-sm" aria-label="Tahun" onchange="this.form.submit()">
                @foreach (range(now()->year, now()->year - 4) as $year)
                    <option value="{{ $year }}" @selected($period->from->year === $year)>{{ $year }}</option>
                @endforeach
            </select>
        </template>
        <noscript><button class="btn btn-outline btn-sm">Tampilkan</button></noscript>
    </form>

    {{-- Ringkasan angka: satu baris bersekat, bukan kartu bertumpuk --}}
    <section class="mb-6 grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-line bg-line xl:grid-cols-5" aria-label="Ringkasan">
        @foreach ([
            ['Pemasukan', \App\Support\Rupiah::format($income), null],
            ['Pengeluaran', \App\Support\Rupiah::format($expenses), null],
            ['Laba bersih', \App\Support\Rupiah::format($net), $net < 0 ? 'text-danger' : null],
            [$period->isYearly() ? 'Rata-rata okupansi' : 'Okupansi', $occupancy === null ? '–' : $occupancy.'%', null],
            ['Tunggakan saat ini', \App\Support\Rupiah::format($arrearsTotal), $arrearsTotal > 0 ? 'text-danger' : null],
        ] as [$label, $value, $tone])
            <div @class(['bg-white px-5 py-4', 'col-span-2 xl:col-span-1' => $loop->last])>
                <p class="text-sm text-ink-soft">{{ $label }}</p>
                <p @class(['num mt-1 text-xl font-extrabold tracking-tight whitespace-nowrap', $tone])>{{ $value }}</p>
            </div>
        @endforeach
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
        <section class="panel min-w-0 p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="font-bold">Pemasukan dan pengeluaran</h2>
                <p class="text-sm text-ink-soft">{{ $series[0]['month']->translatedFormat('M Y') }} – {{ end($series)['month']->translatedFormat('M Y') }}</p>
            </div>
            <div class="mt-4 h-64">
                <canvas data-chart='@json($moneyChart)' role="img" aria-label="Grafik batang pemasukan dan pengeluaran per bulan. Angka lengkap ada di tabel di bawahnya."></canvas>
            </div>
        </section>

        <section class="panel min-w-0 p-5">
            <h2 class="font-bold">Tingkat hunian</h2>
            <p class="text-sm text-ink-soft">Persentase kamar yang disewa tiap bulan</p>
            <div class="mt-4 h-56">
                <canvas data-chart='@json($occupancyChart)' role="img" aria-label="Grafik garis okupansi per bulan. Angka lengkap ada di tabel."></canvas>
            </div>
        </section>
    </div>

    {{-- Tabel per bulan: tampilan tabel dari kedua grafik --}}
    <details class="panel mt-6" @if ($period->isYearly()) open @endif>
        <summary class="cursor-pointer px-5 py-4 font-bold">Angka per bulan</summary>
        <div class="overflow-x-auto border-t border-line">
            <table class="w-full min-w-[560px] text-sm">
                <thead class="bg-mist text-left text-ink-soft">
                    <tr>
                        <th class="px-5 py-2.5 font-semibold">Bulan</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Pemasukan</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Pengeluaran</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Laba bersih</th>
                        <th class="px-5 py-2.5 text-right font-semibold">Okupansi</th>
                    </tr>
                </thead>
                <tbody class="num divide-y divide-line">
                    @foreach ($series as $row)
                        <tr>
                            <td class="px-5 py-2.5">{{ $row['month']->translatedFormat('F Y') }}</td>
                            <td class="px-3 py-2.5 text-right">@rupiah($row['income'])</td>
                            <td class="px-3 py-2.5 text-right">@rupiah($row['expenses'])</td>
                            <td @class(['px-3 py-2.5 text-right font-semibold', 'text-danger' => $row['net'] < 0])>@rupiah($row['net'])</td>
                            <td class="px-5 py-2.5 text-right">{{ $row['occupancy'] === null ? '–' : $row['occupancy'].'%' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Pengeluaran per kategori --}}
        <section class="panel">
            <div class="flex items-baseline justify-between gap-2 border-b border-line px-5 py-4">
                <h2 class="font-bold">Pengeluaran per kategori</h2>
                <a href="{{ route('admin.pengeluaran.index', $period->isYearly() ? [] : ['bulan' => $period->from->format('Y-m')]) }}" class="text-sm font-semibold text-primary">Kelola</a>
            </div>
            <ul class="space-y-3.5 p-5 text-sm">
                @foreach (ExpenseCategory::cases() as $category)
                    @php($amount = $expensesByCategory[$category->value])
                    <li>
                        <div class="flex justify-between gap-3">
                            <span>{{ $category->label() }}</span>
                            <span class="num font-semibold">@rupiah($amount)</span>
                        </div>
                        <div class="mt-1.5 h-1.5 rounded-full bg-mist" aria-hidden="true">
                            <div class="h-1.5 rounded-full bg-[#8a6fb0]" style="width: {{ $amount > 0 ? max(2, round($amount / $maxCategory * 100)) : 0 }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Tunggakan --}}
        <section class="panel">
            <div class="flex items-baseline justify-between gap-2 border-b border-line px-5 py-4">
                <h2 class="font-bold">Daftar tunggakan</h2>
                <span class="num text-sm font-semibold text-danger">@rupiah($arrearsTotal)</span>
            </div>
            @if ($arrears->isEmpty())
                <p class="flex items-center gap-2 px-5 py-6 text-sm text-ink-soft"><x-lucide-circle-check class="size-5 text-primary" />Tidak ada tunggakan.</p>
            @else
                <ul class="divide-y divide-line text-sm">
                    @foreach ($arrears as $invoice)
                        <li>
                            <a href="{{ route('admin.tagihan.show', $invoice) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-mist/60">
                                <div>
                                    <p class="font-semibold">{{ $invoice->contract->tenant->full_name }} <span class="font-normal text-ink-soft">· {{ $invoice->contract->room->name }}</span></p>
                                    <p class="text-ink-soft">{{ $invoice->periodLabel() }} · lewat {{ (int) $invoice->due_date->diffInDays(today()) }} hari</p>
                                </div>
                                <span class="num font-semibold">@rupiah($invoice->total)</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Rincian pemasukan --}}
    <section class="panel mt-6">
        <h2 class="border-b border-line px-5 py-4 font-bold">Rincian pemasukan · {{ $period->label() }}</h2>
        @if ($incomeRows->isEmpty())
            <p class="px-5 py-6 text-sm text-ink-soft">Belum ada pemasukan di periode ini.</p>
        @else
            <div class="max-h-[420px] overflow-auto">
                <table class="w-full min-w-[560px] text-sm">
                    <thead class="sticky top-0 bg-mist text-left text-ink-soft">
                        <tr>
                            <th class="px-5 py-2.5 font-semibold">Tanggal</th>
                            <th class="px-3 py-2.5 font-semibold">Dari</th>
                            <th class="px-3 py-2.5 font-semibold">Keterangan</th>
                            <th class="px-5 py-2.5 text-right font-semibold">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($incomeRows as $row)
                            <tr>
                                <td class="px-5 py-2.5 whitespace-nowrap">{{ $row['date']->translatedFormat('j M Y') }}</td>
                                <td class="px-3 py-2.5">{{ $row['name'] }}</td>
                                <td class="px-3 py-2.5 text-ink-soft">{{ $row['source'] }} · {{ $row['description'] }}</td>
                                <td class="num px-5 py-2.5 text-right font-semibold">@rupiah($row['amount'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>
