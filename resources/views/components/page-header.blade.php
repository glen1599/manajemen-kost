@props(['title', 'description' => null, 'back' => null, 'backLabel' => 'Kembali'])

<div {{ $attributes->class('mb-6') }}>
    @if ($back)
        <a href="{{ $back }}" class="mb-3 inline-flex items-center gap-1.5 text-sm font-medium text-ink-soft hover:text-primary">
            <x-lucide-arrow-left class="size-4" />{{ $backLabel }}
        </a>
    @endif
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-extrabold tracking-tight">{{ $title }}</h1>
                {{ $badge ?? '' }}
            </div>
            @if ($description)
                <p class="mt-1 text-ink-soft">{{ $description }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
</div>
