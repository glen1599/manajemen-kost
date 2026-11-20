<x-layouts.public title="Daftar kamar" :description="'Daftar kamar '.kost('nama').' lengkap dengan foto, harga per bulan, dan status ketersediaan.'">
    <section class="mx-auto max-w-6xl px-4 pt-10 pb-20 sm:px-6 sm:pt-14">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Daftar kamar</h1>
                <p class="mt-2 text-ink-soft">Status ketersediaan diperbarui otomatis setiap ada penyewa masuk atau keluar.</p>
            </div>
            <nav class="flex gap-1 rounded-[10px] bg-mist p-1 text-sm" aria-label="Saring kamar">
                <a href="{{ route('kamar.index') }}" @class(['rounded-lg px-3 py-1.5 font-semibold', 'bg-white shadow-soft' => ! $onlyAvailable, 'text-ink-soft' => $onlyAvailable])>Semua kamar</a>
                <a href="{{ route('kamar.index', ['status' => 'tersedia']) }}" @class(['rounded-lg px-3 py-1.5 font-semibold', 'bg-white shadow-soft' => $onlyAvailable, 'text-ink-soft' => ! $onlyAvailable])>Hanya yang tersedia</a>
            </nav>
        </div>

        @if ($rooms->isEmpty())
            <x-empty-state icon="door-closed" title="Semua kamar sedang terisi" class="mt-10">
                Tanyakan lewat WhatsApp kapan kamar berikutnya kosong.
            </x-empty-state>
        @else
            <div class="mt-10 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($rooms as $room)
                    <x-room-card :room="$room" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.public>
