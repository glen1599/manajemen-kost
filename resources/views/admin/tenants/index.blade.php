<x-layouts.admin title="Penyewa">
    <x-page-header title="Penyewa">
        <x-slot:actions>
            <a href="{{ route('admin.penyewa.create') }}" class="btn btn-primary"><x-lucide-user-plus />Tambah penyewa</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex gap-1 rounded-[10px] bg-mist p-1 text-sm" aria-label="Saring penyewa">
            @foreach (['aktif' => 'Sedang menyewa', 'tidak-aktif' => 'Tidak menyewa', 'semua' => 'Semua'] as $value => $label)
                <a href="{{ route('admin.penyewa.index', array_filter(['status' => $value, 'cari' => $search])) }}"
                   @class(['rounded-lg px-3 py-1.5 font-semibold', 'bg-white text-ink shadow-soft' => $filter === $value, 'text-ink-soft hover:text-ink' => $filter !== $value])
                   @if ($filter === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <form method="GET" class="relative w-full sm:w-72" role="search">
            <input type="hidden" name="status" value="{{ $filter }}">
            <x-lucide-search class="pointer-events-none absolute top-1/2 left-3 size-[18px] -translate-y-1/2 text-ink-soft" />
            <input type="search" name="cari" value="{{ $search }}" placeholder="Cari nama atau nomor HP" class="input pl-10" aria-label="Cari penyewa">
        </form>
    </div>

    @if ($tenants->isEmpty())
        <x-empty-state icon="users" :title="$search ? 'Tidak ada penyewa yang cocok' : 'Belum ada penyewa di daftar ini'">
            @unless ($search)
                Penyewa baru bisa ditambahkan langsung, atau dari booking yang diterima.
            @endunless
        </x-empty-state>
    @else
        <ul class="panel divide-y divide-line">
            @foreach ($tenants as $tenant)
                <li>
                    <a href="{{ route('admin.penyewa.show', $tenant) }}" class="flex items-center gap-4 px-4 py-3.5 hover:bg-mist/60 sm:px-5">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-mist text-sm font-bold text-ink-soft">
                            {{ collect(explode(' ', $tenant->full_name))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $tenant->full_name }}</p>
                            <p class="text-sm text-ink-soft">{{ $tenant->phone }}</p>
                        </div>
                        <div class="hidden text-right text-sm sm:block">
                            @if ($tenant->activeContract)
                                <p class="font-semibold">{{ $tenant->activeContract->room->name }}</p>
                                <p class="text-ink-soft">sampai {{ $tenant->activeContract->end_date->translatedFormat('M Y') }}</p>
                            @else
                                <p class="text-ink-soft">Tidak menyewa</p>
                            @endif
                        </div>
                        @if ($tenant->user)
                            <x-lucide-key-round class="size-[18px] shrink-0 text-primary" aria-label="Punya akun portal" />
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-5">{{ $tenants->links() }}</div>
    @endif
</x-layouts.admin>
