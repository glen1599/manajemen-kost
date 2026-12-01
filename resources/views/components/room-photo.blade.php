{{--
    Foto kamar. Bila foto asli belum diunggah, tampil ilustrasi berlabel jelas.
    Atur ukuran lewat class (misalnya aspect-[4/3]). `variant` memilih variasi ilustrasi.
--}}
@props(['photo' => null, 'alt' => '', 'eager' => false, 'variant' => 0, 'caption' => 'Ilustrasi · foto asli menyusul'])

@if ($photo)
    <img src="{{ $photo->url() }}" alt="{{ $alt }}" @if (! $eager) loading="lazy" @endif decoding="async"
         {{ $attributes->class('block bg-mist object-cover') }}>
@else
    <x-room-illustration :variant="$variant" :caption="$caption" role="img"
                         :aria-label="($alt ?: 'Kamar').' (ilustrasi, foto asli belum tersedia)'"
                         {{ $attributes }} />
@endif
