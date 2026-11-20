<x-layouts.admin title="Dashboard">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h1 class="text-2xl font-extrabold tracking-tight">Ringkasan {{ now()->translatedFormat('F Y') }}</h1>
        <p class="text-sm text-ink-soft">{{ now()->translatedFormat('l, j F Y') }}</p>
    </div>

    <section class="panel mt-6 p-4 sm:p-5">
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
            <p class="text-sm"><span class="num text-xl font-extrabold">{{ $occupied }} / {{ $rooms->count() }}</span> <span class="text-ink-soft">kamar terisi ({{ $occupancy }}%)</span></p>
            <a href="{{ route('admin.kamar.index') }}" class="text-sm font-semibold text-primary">Kelola kamar</a>
        </div>
        @if ($rooms->isEmpty())
            <p class="text-sm text-ink-soft">Belum ada kamar.</p>
        @else
            <x-room-board :rooms="$rooms" :show-occupant="true" link-to="admin.kamar.show" />
        @endif
    </section>

    <section class="panel mt-6">
        <h2 class="border-b border-line px-5 py-4 font-bold">Kontrak berakhir dalam 30 hari</h2>
        @if ($endingSoon->isEmpty())
            <p class="px-5 py-6 text-sm text-ink-soft">Tidak ada kontrak yang segera berakhir.</p>
        @else
            <ul class="divide-y divide-line">
                @foreach ($endingSoon as $contract)
                    <li>
                        <a href="{{ route('admin.kontrak.show', $contract) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 hover:bg-mist/60">
                            <div>
                                <p class="font-semibold">{{ $contract->tenant->full_name }} <span class="font-normal text-ink-soft">· {{ $contract->room->name }}</span></p>
                                <p class="text-sm text-ink-soft">Berakhir {{ $contract->end_date->translatedFormat('j F Y') }}</p>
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

    <p class="mt-6 text-sm text-ink-soft">Pendapatan, tunggakan, booking baru, dan keluhan terbuka akan tampil di sini setelah modul tagihan dan booking aktif.</p>
</x-layouts.admin>
