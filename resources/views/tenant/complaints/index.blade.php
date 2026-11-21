<x-layouts.tenant title="Keluhan">
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold tracking-tight">Keluhan & perbaikan</h1>
        @if ($canCreate)
            <a href="{{ route('penyewa.keluhan.create') }}" class="btn btn-primary btn-sm"><x-lucide-plus />Ajukan</a>
        @endif
    </div>
    <p class="mt-1 text-sm text-ink-soft">Laporkan kerusakan atau masalah di kamar, misalnya kran bocor atau lampu mati.</p>

    @if ($complaints->isEmpty())
        <x-empty-state icon="wrench" title="Belum ada keluhan" class="mt-6">
            @if ($canCreate)
                Ada yang rusak? <a href="{{ route('penyewa.keluhan.create') }}" class="font-semibold text-primary">Ajukan keluhan</a> beserta fotonya.
            @endif
        </x-empty-state>
    @else
        <ul class="panel mt-6 divide-y divide-line">
            @foreach ($complaints as $complaint)
                <li>
                    <a href="{{ route('penyewa.keluhan.show', $complaint) }}" class="flex items-center justify-between gap-3 px-4 py-3.5 hover:bg-mist/60">
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ $complaint->title }}</p>
                            <p class="text-sm text-ink-soft">{{ $complaint->created_at->translatedFormat('j M Y') }} · {{ $complaint->room->name }}</p>
                        </div>
                        <x-badge :color="$complaint->status->color()">{{ $complaint->status->label() }}</x-badge>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.tenant>
