{{-- Foto kamar, atau bidang netral bila foto belum diunggah. Atur ukuran lewat class (misalnya aspect-[4/3]). --}}
@props(['photo' => null, 'alt' => '', 'label' => null, 'eager' => false])

@if ($photo)
    <img src="{{ $photo->url() }}" alt="{{ $alt }}" @if (! $eager) loading="lazy" @endif decoding="async"
         {{ $attributes->class('block bg-mist object-cover') }}>
@else
    <div role="img" aria-label="{{ $alt ?: 'Foto belum tersedia' }}"
         {{ $attributes->class('flex flex-col items-center justify-center gap-2 bg-mist text-ink-soft/70') }}>
        <x-lucide-bed-double class="size-9" stroke-width="1.25" />
        <span class="text-xs font-medium">{{ $label ?? 'Foto menyusul' }}</span>
    </div>
@endif
