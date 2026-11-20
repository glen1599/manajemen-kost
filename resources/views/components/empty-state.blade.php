@props(['icon' => 'inbox', 'title'])

<div {{ $attributes->class('panel px-6 py-10 text-center') }}>
    <x-dynamic-component :component="'lucide-'.$icon" class="mx-auto size-8 text-ink-soft" />
    <p class="mt-3 font-bold">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="mx-auto mt-1 max-w-md text-sm text-ink-soft">{{ $slot }}</div>
    @endif
</div>
