<x-layouts.tenant title="Pengumuman">
    <h1 class="text-2xl font-extrabold tracking-tight">Pengumuman</h1>

    @if ($announcements->isEmpty())
        <x-empty-state icon="megaphone" title="Belum ada pengumuman" class="mt-6" />
    @else
        <div class="mt-6 space-y-4">
            @foreach ($announcements as $announcement)
                <article @class(['panel p-5', 'border-primary-line' => $announcement->is_pinned])>
                    <div class="flex flex-wrap items-center gap-2 text-sm text-ink-soft">
                        @if ($announcement->is_pinned)
                            <span class="inline-flex items-center gap-1 font-semibold text-primary"><x-lucide-pin class="size-4" />Disematkan</span>
                            <span aria-hidden="true">·</span>
                        @endif
                        <time datetime="{{ $announcement->published_at->toIso8601String() }}">{{ $announcement->published_at->translatedFormat('j F Y') }}</time>
                    </div>
                    <h2 class="mt-1 text-lg font-bold">{{ $announcement->title }}</h2>
                    <p class="mt-2 text-sm leading-relaxed whitespace-pre-line">{{ $announcement->body }}</p>
                </article>
            @endforeach
        </div>

        <div class="mt-5">{{ $announcements->links() }}</div>
    @endif
</x-layouts.tenant>
