@props(['color' => 'gray'])

@php
    $classes = match ($color) {
        'green' => 'bg-primary-soft text-primary',
        'yellow' => 'bg-warn-soft text-warn',
        'red' => 'bg-danger-soft text-danger',
        default => 'bg-mist text-ink-soft',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[13px] font-semibold whitespace-nowrap', $classes]) }}>
    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    {{ $slot }}
</span>
