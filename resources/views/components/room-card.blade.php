@props(['room'])

<a href="{{ route('kamar.show', $room) }}" {{ $attributes->class('group block') }}>
    <div class="relative overflow-hidden rounded-2xl">
        <x-room-photo :photo="$room->coverPhoto" :alt="'Foto '.$room->name" :variant="$room->id" caption="Ilustrasi" class="aspect-[4/3] w-full transition-transform duration-300 group-hover:scale-[1.02]" />
        <x-badge :color="$room->status->color()" class="absolute top-3 left-3 bg-white! shadow-soft">{{ $room->status->label() }}</x-badge>
    </div>
    <div class="mt-3 flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="font-bold group-hover:text-primary">{{ $room->name }}</h3>
            <p class="mt-0.5 text-sm text-ink-soft">{{ $room->size }} · Lantai {{ $room->floor }}</p>
        </div>
        <p class="num shrink-0 text-right font-extrabold">@rupiah($room->monthly_price)<span class="block text-xs font-normal text-ink-soft">per bulan</span></p>
    </div>
    @if ($room->relationLoaded('facilities') && $room->facilities->isNotEmpty())
        <p class="mt-2 line-clamp-1 text-sm text-ink-soft">{{ $room->facilities->pluck('name')->implode(' · ') }}</p>
    @endif
</a>
