<x-layouts.admin title="Pengumuman">
    <x-page-header title="Pengumuman" description="Informasi untuk semua penyewa. Tampil di beranda portal penyewa.">
        <x-slot:actions>
            <a href="{{ route('admin.pengumuman.create') }}" class="btn btn-primary"><x-lucide-plus />Tulis pengumuman</a>
        </x-slot:actions>
    </x-page-header>

    @if ($announcements->isEmpty())
        <x-empty-state icon="megaphone" title="Belum ada pengumuman">
            Contoh: jadwal pemadaman air, kerja bakti, atau perubahan aturan kost.
        </x-empty-state>
    @else
        <ul class="panel divide-y divide-line">
            @foreach ($announcements as $announcement)
                <li>
                    <a href="{{ route('admin.pengumuman.edit', $announcement) }}" class="flex flex-wrap items-start justify-between gap-3 px-5 py-4 hover:bg-mist/60">
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 font-semibold">
                                @if ($announcement->is_pinned)
                                    <x-lucide-pin class="size-4 shrink-0 text-primary" aria-label="Disematkan" />
                                @endif
                                {{ $announcement->title }}
                            </p>
                            <p class="mt-1 line-clamp-2 text-sm text-ink-soft">{{ $announcement->body }}</p>
                        </div>
                        @if ($announcement->isPublished())
                            <span class="text-sm text-ink-soft">{{ $announcement->published_at->translatedFormat('j M Y') }}</span>
                        @else
                            <x-badge>Draf</x-badge>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-5">{{ $announcements->links() }}</div>
    @endif
</x-layouts.admin>
