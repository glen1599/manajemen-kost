@php
    $cover = $room->photos->first();
    $available = $room->isAvailable();
@endphp

<x-layouts.public :title="$room->name.' · '.\App\Support\Rupiah::format($room->monthly_price).'/bulan'"
                  :description="$room->name.' di '.kost('nama').', ukuran '.$room->size.', '.$room->status->label().'. '.\Illuminate\Support\Str::limit((string) $room->description, 110)"
                  :image="$cover?->url()">
    <div class="mx-auto max-w-6xl px-4 pt-6 pb-28 sm:px-6 sm:pt-10 lg:pb-20">
        <a href="{{ route('kamar.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-soft hover:text-primary"><x-lucide-arrow-left class="size-4" />Semua kamar</a>

        <div class="mt-5 grid gap-8 lg:grid-cols-[1.35fr_1fr] lg:gap-12">
            {{-- Galeri --}}
            <div x-data="{ active: 0 }">
                @if ($room->photos->isEmpty())
                    <x-room-photo :alt="'Foto '.$room->name" :variant="$room->id" class="aspect-[4/3] w-full rounded-2xl" />
                @else
                    <div class="relative overflow-hidden rounded-2xl bg-mist">
                        @foreach ($room->photos as $photo)
                            <img src="{{ $photo->url() }}" alt="Foto {{ $room->name }} {{ $loop->iteration }} dari {{ $room->photos->count() }}"
                                 x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak loading="lazy" @endif
                                 class="aspect-[4/3] w-full object-cover">
                        @endforeach
                    </div>
                    @if ($room->photos->count() > 1)
                        <div class="mt-3 grid grid-cols-5 gap-2">
                            @foreach ($room->photos as $photo)
                                <button type="button" @click="active = {{ $loop->index }}" class="overflow-hidden rounded-lg ring-offset-2"
                                        :class="active === {{ $loop->index }} ? 'ring-2 ring-primary' : 'opacity-70 hover:opacity-100'"
                                        aria-label="Tampilkan foto {{ $loop->iteration }}">
                                    <img src="{{ $photo->url() }}" alt="" class="aspect-square w-full object-cover" loading="lazy">
                                </button>
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>

            {{-- Info --}}
            <div>
                <x-badge :color="$room->status->color()">{{ $room->status->label() }}</x-badge>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $room->name }}</h1>
                <p class="mt-1 text-ink-soft">{{ $room->size }} · Lantai {{ $room->floor }}</p>
                <p class="num mt-5 text-3xl font-extrabold">@rupiah($room->monthly_price) <span class="text-base font-normal text-ink-soft">/ bulan</span></p>

                <div class="mt-6 hidden gap-3 lg:flex">
                    @if ($available)
                        <a href="{{ route('booking.create', ['kamar' => $room->code]) }}" class="btn btn-primary flex-1">Booking / survei kamar ini</a>
                    @endif
                    <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" @class(['btn btn-outline', 'flex-1' => ! $available])><x-lucide-message-circle />Tanya via WhatsApp</a>
                </div>

                @unless ($available)
                    <p class="mt-5 rounded-xl bg-mist px-4 py-3 text-sm">
                        Kamar ini sedang {{ strtolower($room->status->label()) }}.
                        <a href="{{ route('kamar.index', ['status' => 'tersedia']) }}" class="font-semibold text-primary">Lihat kamar yang tersedia</a>
                    </p>
                @endunless

                @if ($room->facilities->isNotEmpty())
                    <section class="mt-8 border-t border-line pt-6">
                        <h2 class="font-bold">Fasilitas kamar</h2>
                        <ul class="mt-3 grid grid-cols-2 gap-3 text-sm">
                            @foreach ($room->facilities as $facility)
                                <li class="flex items-center gap-2.5"><x-dynamic-component :component="'lucide-'.$facility->icon" class="size-5 text-primary" />{{ $facility->name }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($sharedFacilities->isNotEmpty())
                    <section class="mt-6 border-t border-line pt-6">
                        <h2 class="font-bold">Fasilitas bersama</h2>
                        <p class="mt-2 text-sm text-ink-soft">{{ $sharedFacilities->pluck('name')->implode(' · ') }}</p>
                    </section>
                @endif

                @if ($room->description)
                    <section class="mt-6 border-t border-line pt-6">
                        <h2 class="font-bold">Tentang kamar ini</h2>
                        <p class="mt-2 leading-relaxed whitespace-pre-line text-ink-soft">{{ $room->description }}</p>
                    </section>
                @endif
            </div>
        </div>

        @if ($otherRooms->isNotEmpty())
            <section class="mt-16 border-t border-line pt-10">
                <h2 class="text-xl font-extrabold tracking-tight">Kamar lain yang tersedia</h2>
                <div class="mt-6 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($otherRooms as $other)
                        <x-room-card :room="$other" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Tombol tetap di bawah layar HP --}}
    <div class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-2 gap-2 border-t border-line bg-white p-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:hidden">
        <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" @class(['btn btn-outline', 'col-span-2' => ! $available])><x-lucide-message-circle />WhatsApp</a>
        @if ($available)
            <a href="{{ route('booking.create', ['kamar' => $room->code]) }}" class="btn btn-primary">Booking survei</a>
        @endif
    </div>
</x-layouts.public>
