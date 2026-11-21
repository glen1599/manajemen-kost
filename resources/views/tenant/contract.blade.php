<x-layouts.tenant title="Kontrak saya">
    <h1 class="text-2xl font-extrabold tracking-tight">Kontrak saya</h1>

    @if (! $active)
        <x-empty-state icon="file-text" title="Tidak ada kontrak aktif" class="mt-6">
            Hubungi pemilik kost bila Anda merasa ini keliru.
        </x-empty-state>
    @else
        <section class="panel mt-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-4">
                <div>
                    <p class="text-lg font-bold">{{ $active->room->name }}</p>
                    <p class="text-sm text-ink-soft">{{ $active->number }} · {{ $active->room->size }}</p>
                </div>
                <x-badge :color="$active->status->color()">{{ $active->status->label() }}</x-badge>
            </div>
            <dl class="grid gap-x-6 gap-y-4 p-5 text-sm sm:grid-cols-2">
                <div><dt class="text-ink-soft">Masa sewa</dt><dd class="mt-0.5 font-semibold">{{ $active->start_date->translatedFormat('j F Y') }} – {{ $active->end_date->translatedFormat('j F Y') }}</dd></div>
                <div><dt class="text-ink-soft">Sisa masa sewa</dt><dd class="mt-0.5 font-semibold">{{ $active->daysUntilEnd() >= 0 ? $active->daysUntilEnd().' hari' : 'Sudah lewat, hubungi pemilik' }}</dd></div>
                <div><dt class="text-ink-soft">Sewa per bulan</dt><dd class="num mt-0.5 font-semibold">@rupiah($active->monthly_rent)</dd></div>
                <div><dt class="text-ink-soft">Jatuh tempo</dt><dd class="mt-0.5 font-semibold">Setiap tanggal {{ $active->due_day }}</dd></div>
                <div><dt class="text-ink-soft">Deposit</dt><dd class="num mt-0.5 font-semibold">@rupiah($active->deposit)</dd></div>
            </dl>
            @if ($active->room->facilities->isNotEmpty())
                <div class="border-t border-line px-5 py-4 text-sm">
                    <p class="text-ink-soft">Fasilitas kamar</p>
                    <p class="mt-1">{{ $active->room->facilities->pluck('name')->implode(' · ') }}</p>
                </div>
            @endif
        </section>

        @php($rules = app(\App\Services\SettingService::class)->lines('aturan'))
        @if ($rules)
            <section class="panel mt-6 p-5 text-sm">
                <h2 class="font-bold">Aturan kost</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($rules as $rule)
                        <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-primary" />{{ $rule }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif

    @if ($history->isNotEmpty())
        <section class="mt-6">
            <h2 class="text-sm font-semibold text-ink-soft">Kontrak sebelumnya</h2>
            <ul class="panel mt-3 divide-y divide-line text-sm">
                @foreach ($history as $contract)
                    <li class="flex items-center justify-between gap-3 px-4 py-3">
                        <span>{{ $contract->room->name }} · {{ $contract->start_date->translatedFormat('M Y') }} – {{ ($contract->ended_at ?? $contract->end_date)->translatedFormat('M Y') }}</span>
                        <x-badge :color="$contract->status->color()">{{ $contract->status->label() }}</x-badge>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.tenant>
