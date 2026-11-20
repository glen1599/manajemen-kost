<x-layouts.admin title="Kamar">
    <x-page-header title="Kamar" description="{{ $rooms->count() }} kamar. Status berubah otomatis mengikuti kontrak sewa.">
        <x-slot:actions>
            <a href="{{ route('admin.kamar.create') }}" class="btn btn-primary"><x-lucide-plus />Tambah kamar</a>
        </x-slot:actions>
    </x-page-header>

    @if ($rooms->isEmpty())
        <x-empty-state icon="door-open" title="Belum ada kamar">
            Tambahkan kamar pertama untuk mulai mencatat penyewa dan tagihan.
        </x-empty-state>
    @else
        <section class="panel p-4 sm:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                <span class="font-semibold">Papan pintu</span>
                <span class="text-ink-soft"><x-badge color="green">{{ $counts['tersedia'] }} tersedia</x-badge></span>
                <span class="text-ink-soft"><x-badge color="yellow">{{ $counts['dipesan'] }} dipesan</x-badge></span>
                <span class="text-ink-soft"><x-badge color="red">{{ $counts['terisi'] }} terisi</x-badge></span>
            </div>
            <x-room-board :rooms="$rooms" :show-occupant="true" link-to="admin.kamar.show" />
        </section>

        <ul class="panel mt-6 divide-y divide-line">
            @foreach ($rooms as $room)
                <li>
                    <a href="{{ route('admin.kamar.show', $room) }}" class="flex items-center gap-4 p-4 hover:bg-mist/60">
                        @if ($room->coverPhoto)
                            <img src="{{ $room->coverPhoto->url() }}" alt="" class="size-16 shrink-0 rounded-lg object-cover" loading="lazy">
                        @else
                            <span class="grid size-16 shrink-0 place-items-center rounded-lg bg-mist text-ink-soft"><x-lucide-image class="size-6" /></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold">{{ $room->name }}</span>
                                <x-badge :color="$room->status->color()">{{ $room->status->label() }}</x-badge>
                            </div>
                            <p class="mt-0.5 text-sm text-ink-soft">{{ $room->code }} · Lantai {{ $room->floor }} · {{ $room->size }}</p>
                            @if ($room->activeContract)
                                <p class="mt-0.5 truncate text-sm">Dihuni {{ $room->activeContract->tenant->full_name }}</p>
                            @endif
                        </div>
                        <div class="text-right">
                            <p class="num font-bold">@rupiah($room->monthly_price)</p>
                            <p class="text-xs text-ink-soft">per bulan</p>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
