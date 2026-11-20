<x-layouts.admin title="Kontrak sewa">
    <x-page-header title="Kontrak sewa">
        <x-slot:actions>
            <a href="{{ route('admin.kontrak.create') }}" class="btn btn-primary"><x-lucide-file-plus />Buat kontrak</a>
        </x-slot:actions>
    </x-page-header>

    <nav class="mb-5 inline-flex flex-wrap gap-1 rounded-[10px] bg-mist p-1 text-sm" aria-label="Saring status kontrak">
        @foreach ([null => 'Semua', ...collect(\App\Enums\ContractStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()] as $value => $label)
            @php($isCurrent = ($status?->value ?? '') === (string) $value)
            <a href="{{ route('admin.kontrak.index', array_filter(['status' => $value])) }}"
               @class(['rounded-lg px-3 py-1.5 font-semibold', 'bg-white text-ink shadow-soft' => $isCurrent, 'text-ink-soft hover:text-ink' => ! $isCurrent])
               @if ($isCurrent) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($contracts->isEmpty())
        <x-empty-state icon="file-text" title="Belum ada kontrak">
            Kontrak dibuat saat penyewa mulai menempati kamar. Status kamar otomatis menjadi terisi.
        </x-empty-state>
    @else
        <div class="panel overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-mist text-left text-ink-soft">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Penyewa</th>
                        <th class="px-3 py-3 font-semibold">Kamar</th>
                        <th class="px-3 py-3 font-semibold">Masa sewa</th>
                        <th class="px-3 py-3 text-right font-semibold">Sewa/bulan</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($contracts as $contract)
                        <tr class="hover:bg-mist/60">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.kontrak.show', $contract) }}" class="font-semibold hover:text-primary">{{ $contract->tenant->full_name }}</a>
                                <p class="text-xs text-ink-soft">{{ $contract->number }}</p>
                            </td>
                            <td class="px-3 py-3.5">{{ $contract->room->name }}</td>
                            <td class="px-3 py-3.5">
                                {{ $contract->start_date->translatedFormat('j M Y') }} – {{ $contract->end_date->translatedFormat('j M Y') }}
                                @if ($contract->isOverdueForRenewal())
                                    <p class="text-xs font-semibold text-danger">Lewat masa sewa, perpanjang atau akhiri</p>
                                @elseif ($contract->isActive() && $contract->daysUntilEnd() <= 30)
                                    <p class="text-xs font-semibold text-warn">Berakhir {{ $contract->daysUntilEnd() }} hari lagi</p>
                                @endif
                            </td>
                            <td class="num px-3 py-3.5 text-right">@rupiah($contract->monthly_rent)</td>
                            <td class="px-5 py-3.5"><x-badge :color="$contract->status->color()">{{ $contract->status->label() }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-5">{{ $contracts->links() }}</div>
    @endif
</x-layouts.admin>
