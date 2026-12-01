{{--
    Ilustrasi kamar (bukan foto) untuk kamar yang belum punya foto asli.
    Tiga variasi supaya daftar kamar tidak seragam. Selalu diberi label "Ilustrasi"
    agar calon penyewa tidak mengira ini foto kamar sebenarnya.
--}}
@props(['variant' => 0, 'caption' => 'Ilustrasi · foto asli menyusul'])

@php($variant = abs((int) $variant) % 3)

<div {{ $attributes->class('relative overflow-hidden bg-[#f4f6f5]') }}>
    <svg viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" class="absolute inset-0 size-full" aria-hidden="true">
        {{-- dinding & lantai --}}
        <rect width="400" height="300" fill="#f4f6f5" />
        <rect y="226" width="400" height="74" fill="#e8ede9" />
        <line x1="0" y1="226" x2="400" y2="226" stroke="#d5ddd8" stroke-width="2" />

        @if ($variant === 0)
            {{-- kamar tidur: jendela, AC, kasur, nakas --}}
            <rect x="52" y="48" width="112" height="92" rx="4" fill="#e7f4ed" stroke="#b8dcc8" stroke-width="3" />
            <line x1="108" y1="48" x2="108" y2="140" stroke="#b8dcc8" stroke-width="3" />
            <line x1="52" y1="94" x2="164" y2="94" stroke="#b8dcc8" stroke-width="3" />
            <rect x="236" y="40" width="112" height="28" rx="7" fill="#ffffff" stroke="#d5ddd8" stroke-width="2" />
            <line x1="250" y1="58" x2="334" y2="58" stroke="#d5ddd8" stroke-width="2" />
            <circle cx="336" cy="49" r="2.5" fill="#0b7a45" />
            <rect x="206" y="128" width="150" height="62" rx="10" fill="#b8dcc8" />
            <rect x="194" y="176" width="174" height="40" rx="9" fill="#ffffff" stroke="#d5ddd8" stroke-width="2" />
            <rect x="212" y="164" width="52" height="22" rx="9" fill="#ffffff" stroke="#d5ddd8" stroke-width="2" />
            <path d="M256 178 h104 a8 8 0 0 1 8 8 v22 a8 8 0 0 1 -8 8 h-104 z" fill="#0b7a45" />
            <rect x="200" y="214" width="6" height="12" fill="#d5ddd8" />
            <rect x="356" y="214" width="6" height="12" fill="#d5ddd8" />
            <rect x="132" y="184" width="44" height="42" rx="4" fill="#ffffff" stroke="#d5ddd8" stroke-width="2" />
            <line x1="132" y1="205" x2="176" y2="205" stroke="#d5ddd8" stroke-width="2" />
            <line x1="154" y1="184" x2="154" y2="166" stroke="#56615b" stroke-width="2" />
            <path d="M142 166 h24 l-5 -16 h-14 z" fill="#ffffff" stroke="#d5ddd8" stroke-width="2" />
            <path d="M40 226 c0 -18 8 -26 16 -26 s16 8 16 26 z" fill="#b8dcc8" />
            <path d="M56 200 c-6 -14 -2 -24 6 -30 M56 200 c4 -12 12 -18 20 -18" fill="none" stroke="#0b7a45" stroke-width="2.5" stroke-linecap="round" />
        @elseif ($variant === 1)
            {{-- sudut belajar: rak buku, meja, laptop, kursi, jendela --}}
            <rect x="238" y="48" width="112" height="92" rx="4" fill="#e7f4ed" stroke="#b8dcc8" stroke-width="3" />
            <line x1="294" y1="48" x2="294" y2="140" stroke="#b8dcc8" stroke-width="3" />
            <rect x="60" y="78" width="120" height="7" rx="2" fill="#d5ddd8" />
            <rect x="70" y="50" width="10" height="28" rx="1.5" fill="#0b7a45" />
            <rect x="83" y="56" width="10" height="22" rx="1.5" fill="#b8dcc8" />
            <rect x="96" y="46" width="9" height="32" rx="1.5" fill="#56615b" />
            <rect x="108" y="54" width="12" height="24" rx="1.5" fill="#b8dcc8" />
            <path d="M140 78 c0 -10 6 -16 12 -16 s12 6 12 16 z" fill="#b8dcc8" />
            <rect x="44" y="162" width="200" height="10" rx="3" fill="#ffffff" stroke="#d5ddd8" stroke-width="2" />
            <rect x="54" y="172" width="7" height="54" fill="#d5ddd8" />
            <rect x="226" y="172" width="7" height="54" fill="#d5ddd8" />
            <rect x="96" y="126" width="62" height="38" rx="4" fill="#ffffff" stroke="#56615b" stroke-width="2" />
            <rect x="102" y="132" width="50" height="26" rx="2" fill="#e7f4ed" />
            <rect x="88" y="160" width="78" height="4" rx="2" fill="#56615b" />
            <line x1="204" y1="162" x2="212" y2="132" stroke="#56615b" stroke-width="2" />
            <path d="M202 132 h22 l-4 -12 h-14 z" fill="#0b7a45" />
            <rect x="118" y="186" width="56" height="10" rx="4" fill="#0b7a45" />
            <rect x="122" y="150" width="48" height="38" rx="8" fill="#b8dcc8" />
            <line x1="126" y1="196" x2="122" y2="226" stroke="#56615b" stroke-width="2.5" />
            <line x1="166" y1="196" x2="170" y2="226" stroke="#56615b" stroke-width="2.5" />
            <path d="M322 226 c0 -20 9 -28 18 -28 s18 8 18 28 z" fill="#b8dcc8" />
            <path d="M340 198 c-8 -14 -4 -26 4 -32 M340 198 c6 -10 14 -16 22 -14" fill="none" stroke="#0b7a45" stroke-width="2.5" stroke-linecap="round" />
        @else
            {{-- lemari pakaian dan pintu kamar mandi dalam --}}
            <rect x="52" y="64" width="128" height="162" rx="6" fill="#ffffff" stroke="#d5ddd8" stroke-width="2" />
            <line x1="116" y1="64" x2="116" y2="226" stroke="#d5ddd8" stroke-width="2" />
            <rect x="106" y="132" width="4" height="22" rx="2" fill="#56615b" />
            <rect x="122" y="132" width="4" height="22" rx="2" fill="#56615b" />
            <rect x="52" y="58" width="128" height="8" rx="3" fill="#b8dcc8" />
            <rect x="232" y="72" width="96" height="154" rx="4" fill="#e7f4ed" stroke="#b8dcc8" stroke-width="3" />
            <circle cx="314" cy="152" r="4.5" fill="#0b7a45" />
            <rect x="262" y="94" width="36" height="26" rx="5" fill="#ffffff" stroke="#b8dcc8" stroke-width="2" />
            <path d="M272 112 v-8 a8 8 0 0 1 16 0" fill="none" stroke="#0b7a45" stroke-width="2.5" stroke-linecap="round" />
            <circle cx="276" cy="114" r="1.4" fill="#0b7a45" /><circle cx="280" cy="115" r="1.4" fill="#0b7a45" /><circle cx="284" cy="114" r="1.4" fill="#0b7a45" />
            <rect x="236" y="234" width="90" height="12" rx="6" fill="#b8dcc8" />
            <rect x="350" y="96" width="5" height="70" rx="2" fill="#d5ddd8" />
            <rect x="344" y="104" width="18" height="44" rx="4" fill="#0b7a45" />
        @endif
    </svg>

    @if ($caption)
        <span class="absolute right-3 bottom-3 rounded-full bg-white/90 px-2 py-0.5 text-[11px] font-semibold text-ink-soft">{{ $caption }}</span>
    @endif
</div>
