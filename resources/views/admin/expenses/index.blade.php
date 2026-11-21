@use('App\Enums\ExpenseCategory')

<x-layouts.admin title="Pengeluaran">
    <x-page-header title="Pengeluaran" :description="'Biaya operasional kost bulan '.$month->translatedFormat('F Y').'.'">
        <x-slot:actions>
            <a href="{{ route('admin.pengeluaran.create') }}" class="btn btn-primary"><x-lucide-plus />Catat pengeluaran</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <label for="bulan" class="text-sm text-ink-soft">Bulan</label>
            <input type="month" id="bulan" name="bulan" value="{{ $month->format('Y-m') }}" class="input h-9 w-auto text-sm" onchange="this.form.submit()">
            @if ($category)
                <input type="hidden" name="kategori" value="{{ $category->value }}">
            @endif
        </form>
        <a href="{{ route('admin.laporan.index', ['bulan' => $month->format('Y-m')]) }}" class="text-sm font-semibold text-primary">Lihat laporan bulan ini</a>
    </div>

    <section class="panel mb-6 overflow-hidden">
        <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line px-5 py-4">
            <p class="text-sm text-ink-soft">Total {{ $category ? $category->label() : 'semua kategori' }}</p>
            <p class="num text-2xl font-extrabold">@rupiah($total)</p>
        </div>
        <div class="grid grid-cols-2 divide-line sm:grid-cols-3 lg:grid-cols-6 lg:divide-x">
            @foreach (ExpenseCategory::cases() as $case)
                @php($isCurrent = $category === $case)
                <a href="{{ route('admin.pengeluaran.index', array_filter(['bulan' => $month->format('Y-m'), 'kategori' => $isCurrent ? null : $case->value])) }}"
                   @class(['flex flex-col gap-1 px-5 py-3.5 text-sm', 'bg-primary-soft' => $isCurrent, 'hover:bg-mist/60' => ! $isCurrent])
                   @if ($isCurrent) aria-current="true" @endif>
                    <span class="flex items-center gap-2 text-ink-soft"><x-dynamic-component :component="'lucide-'.$case->icon()" class="size-4 shrink-0" />{{ $case->label() }}</span>
                    <span class="num font-bold">@rupiah($byCategory[$case->value] ?? 0)</span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($expenses->isEmpty())
        <x-empty-state icon="wallet" title="Belum ada pengeluaran di bulan ini">
            Catat tagihan PLN, PDAM, internet, perbaikan, dan biaya lain agar laba bersih di laporan akurat.
        </x-empty-state>
    @else
        <ul class="panel divide-y divide-line">
            @foreach ($expenses as $expense)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3.5 sm:px-5">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-mist text-ink-soft">
                        <x-dynamic-component :component="'lucide-'.$expense->category->icon()" class="size-[18px]" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $expense->description }}</p>
                        <p class="text-sm text-ink-soft">{{ $expense->category->label() }} · {{ $expense->spent_on->translatedFormat('j F Y') }}</p>
                    </div>
                    <p class="num font-bold">@rupiah($expense->amount)</p>
                    <div class="flex items-center gap-1">
                        @if ($expense->hasReceipt())
                            <a href="{{ route('admin.pengeluaran.nota', $expense) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm" title="Lihat nota"><x-lucide-receipt /><span class="sr-only">Lihat nota</span></a>
                        @endif
                        <a href="{{ route('admin.pengeluaran.edit', $expense) }}" class="btn btn-ghost btn-sm" title="Ubah"><x-lucide-pencil /><span class="sr-only">Ubah</span></a>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
