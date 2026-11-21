<x-layouts.tenant :title="$complaint->title">
    <a href="{{ route('penyewa.keluhan.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-soft hover:text-primary"><x-lucide-arrow-left class="size-4" />Keluhan saya</a>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight">{{ $complaint->title }}</h1>
            <p class="text-sm text-ink-soft">{{ $complaint->room->name }} · diajukan {{ $complaint->created_at->translatedFormat('j F Y') }}</p>
        </div>
        <x-badge :color="$complaint->status->color()">{{ $complaint->status->label() }}</x-badge>
    </div>

    <x-complaint-timeline :complaint="$complaint" class="mt-6" />

    @if ($complaint->admin_note)
        <section class="mt-6 rounded-xl border border-primary-line bg-primary-soft p-4 text-sm">
            <p class="font-bold text-primary">Tanggapan pemilik</p>
            <p class="mt-1 whitespace-pre-line">{{ $complaint->admin_note }}</p>
        </section>
    @endif

    <section class="panel mt-6 p-5 text-sm">
        <p class="whitespace-pre-line">{{ $complaint->description }}</p>
        @can('viewPhoto', $complaint)
            <a href="{{ route('dokumen.foto-keluhan', $complaint) }}" target="_blank" rel="noopener" class="mt-4 block overflow-hidden rounded-lg border border-line">
                <img src="{{ route('dokumen.foto-keluhan', $complaint) }}" alt="Foto keluhan" class="max-h-80 w-full object-cover">
            </a>
        @endcan
    </section>
</x-layouts.tenant>
