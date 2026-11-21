<x-layouts.admin title="Tagihan">
    <x-page-header title="Tagihan" description="Tagihan bulanan dibuat otomatis setiap malam untuk semua kontrak aktif.">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.tagihan.buat') }}">
                @csrf
                <button type="submit" class="btn btn-outline"><x-lucide-refresh-cw />Buat tagihan sekarang</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-px overflow-hidden rounded-xl border border-line bg-line sm:grid-cols-2">
        <div class="bg-white px-5 py-4">
            <p class="text-sm text-ink-soft">Total di daftar ini</p>
            <p class="num mt-1 text-2xl font-extrabold">@rupiah($totalShown)</p>
        </div>
        <div class="bg-white px-5 py-4">
            <p class="text-sm text-ink-soft">Tunggakan (lewat jatuh tempo)</p>
            <p @class(['num mt-1 text-2xl font-extrabold', 'text-danger' => $outstanding > 0])>@rupiah($outstanding)</p>
        </div>
    </div>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <nav class="inline-flex max-w-full flex-wrap gap-1 rounded-[10px] bg-mist p-1 text-sm" aria-label="Saring tagihan">
            @foreach ($filters as $value => $item)
                <a href="{{ route('admin.tagihan.index', array_filter(['status' => $value, 'bulan' => $month?->format('Y-m')])) }}"
                   @class(['inline-flex items-center gap-2 rounded-lg px-3 py-1.5 font-semibold', 'bg-white text-ink shadow-soft' => $filter === $value, 'text-ink-soft hover:text-ink' => $filter !== $value])
                   @if ($filter === $value) aria-current="page" @endif>
                    {{ $item['label'] }}
                    @if ($item['count'])
                        <span @class(['num rounded-full px-1.5 text-xs', 'bg-warn-soft text-warn' => $value === 'verifikasi', 'bg-danger-soft text-danger' => $value === 'terlambat', 'bg-mist text-ink-soft' => ! in_array($value, ['verifikasi', 'terlambat'])])>{{ $item['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <form method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $filter }}">
            <label for="bulan" class="text-sm text-ink-soft">Periode</label>
            <input type="month" id="bulan" name="bulan" value="{{ $month?->format('Y-m') }}" class="input h-9 w-auto text-sm" onchange="this.form.submit()">
            @if ($month)
                <a href="{{ route('admin.tagihan.index', ['status' => $filter]) }}" class="text-sm font-semibold text-primary">Semua periode</a>
            @endif
        </form>
    </div>

    @if ($invoices->isEmpty())
        <x-empty-state icon="receipt" title="Tidak ada tagihan di daftar ini">
            Tagihan dibuat otomatis {{ kost('tagihan_hari_sebelum') }} hari sebelum jatuh tempo.
        </x-empty-state>
    @else
        <div class="panel overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead class="bg-mist text-left text-ink-soft">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Penyewa</th>
                        <th class="px-3 py-3 font-semibold">Periode</th>
                        <th class="px-3 py-3 font-semibold">Jatuh tempo</th>
                        <th class="px-3 py-3 text-right font-semibold">Total</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($invoices as $invoice)
                        <tr class="hover:bg-mist/60">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.tagihan.show', $invoice) }}" class="font-semibold hover:text-primary">{{ $invoice->contract->tenant->full_name }}</a>
                                <p class="text-xs text-ink-soft">{{ $invoice->contract->room->name }} · {{ $invoice->number }}</p>
                            </td>
                            <td class="px-3 py-3.5">{{ $invoice->periodLabel() }}</td>
                            <td class="px-3 py-3.5">
                                {{ $invoice->due_date->translatedFormat('j M Y') }}
                                @if (! $invoice->isPaid())
                                    @php($days = $invoice->daysUntilDue())
                                    @if ($days < 0)
                                        <p class="text-xs font-semibold text-danger">Lewat {{ abs($days) }} hari</p>
                                    @elseif ($days <= 3)
                                        <p class="text-xs font-semibold text-warn">{{ $days === 0 ? 'Hari ini' : $days.' hari lagi' }}</p>
                                    @endif
                                @endif
                            </td>
                            <td class="num px-3 py-3.5 text-right font-semibold">@rupiah($invoice->total)</td>
                            <td class="px-5 py-3.5"><x-badge :color="$invoice->status->color()">{{ $invoice->status->label() }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-5">{{ $invoices->links() }}</div>
    @endif
</x-layouts.admin>
