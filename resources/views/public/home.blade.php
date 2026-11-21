@php
    $kostType = ['putra' => 'Kost putra', 'putri' => 'Kost putri', 'campur' => 'Kost campur'][kost('tipe')] ?? 'Kost';
    $ogImage = $heroPhotos->first()?->url();
    $mapsLink = kost('maps_link');
@endphp

<x-layouts.public
    :title="kost('tagline')"
    :description="$kostType.' di '.kost('alamat').'. '.$availableCount.' dari '.$rooms->count().' kamar tersedia, mulai '.\App\Support\Rupiah::format($lowestPrice).' per bulan.'"
    :image="$ogImage">

    {{-- Hero: pesan utama + papan pintu di kiri, foto kamar di kanan --}}
    <section class="mx-auto grid max-w-6xl gap-10 px-4 pt-8 pb-14 sm:px-6 sm:pt-14 lg:grid-cols-[1.05fr_.95fr] lg:items-center lg:gap-12">
        <div>
            <x-sample-tag class="mb-4" />
            <h1 class="max-w-xl text-[2.25rem] leading-[1.08] font-extrabold tracking-tight text-balance sm:text-5xl">{{ kost('tagline') }}</h1>
            <p class="mt-4 max-w-lg text-lg text-ink-soft">
                {{ $kostType }} dengan {{ $rooms->count() }} kamar di {{ kost('alamat') }}.
                @if ($lowestPrice)
                    Sewa mulai <span class="num font-semibold text-ink">@rupiah($lowestPrice)</span> per bulan.
                @endif
            </p>

            @if ($rooms->isNotEmpty())
                <div class="mt-8 max-w-lg">
                    <p class="mb-3 text-sm">
                        <span class="font-bold">{{ $availableCount }} dari {{ $rooms->count() }} kamar tersedia</span>
                        <span class="text-ink-soft">· diperbarui otomatis</span>
                    </p>
                    <x-room-board :rooms="$rooms" link-to="kamar.show" size="sm" />
                    <p class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-soft" aria-hidden="true">
                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-primary"></span>Tersedia</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-warn"></span>Dipesan</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-danger"></span>Terisi</span>
                    </p>
                </div>
            @endif

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('kamar.index', ['status' => 'tersedia']) }}" class="btn btn-primary">Lihat kamar kosong</a>
                <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" class="btn btn-outline"><x-lucide-message-circle />Tanya via WhatsApp</a>
            </div>
        </div>

        <div class="grid h-[300px] grid-cols-[2fr_1fr] grid-rows-2 gap-2 sm:h-[420px] sm:gap-3">
            @foreach (range(0, 2) as $index)
                @php($photo = $heroPhotos->get($index))
                <x-room-photo :photo="$photo" :eager="$index === 0" :variant="$index" :caption="$index === 0 ? 'Ilustrasi · foto asli menyusul' : 'Ilustrasi'"
                              :alt="$photo ? 'Foto '.$photo->room->name : 'Foto kamar menyusul'"
                              :class="'h-full w-full rounded-2xl'.($index === 0 ? ' row-span-2' : '')" />
            @endforeach
        </div>
    </section>

    {{-- Daftar kamar --}}
    <section id="kamar" class="scroll-mt-20 border-t border-line">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-[1.75rem] font-extrabold tracking-tight">Pilih kamar</h2>
                    <p class="mt-1 text-ink-soft">Ketuk kamar untuk melihat foto, ukuran, dan fasilitasnya.</p>
                </div>
                <div class="flex flex-wrap gap-2 text-sm">
                    <x-badge color="green">Tersedia</x-badge>
                    <x-badge color="yellow">Dipesan</x-badge>
                    <x-badge color="red">Terisi</x-badge>
                </div>
            </div>

            <div class="mt-8 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($rooms as $room)
                    <x-room-card :room="$room" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- Fasilitas umum --}}
    <section id="fasilitas" class="scroll-mt-20 border-t border-line bg-mist">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[1fr_1.4fr]">
            <div>
                <h2 class="text-[1.75rem] font-extrabold tracking-tight">Fasilitas bersama</h2>
                @if (kost('deskripsi'))
                    <p class="mt-3 max-w-md leading-relaxed text-ink-soft">{{ kost('deskripsi') }}</p>
                @endif
            </div>
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($sharedFacilities as $facility)
                    <li class="flex items-center gap-3 rounded-xl border border-line bg-white px-4 py-4 text-sm font-semibold">
                        <x-dynamic-component :component="'lucide-'.$facility->icon" class="size-5 shrink-0 text-primary" />
                        {{ $facility->name }}
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Aturan --}}
    @if ($rules)
        <section id="aturan" class="scroll-mt-20 border-t border-line">
            <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[1fr_1.4fr]">
                <div>
                    <h2 class="text-[1.75rem] font-extrabold tracking-tight">Aturan kost</h2>
                    <p class="mt-3 max-w-md text-ink-soft">Supaya semua penghuni nyaman. Tanyakan lewat WhatsApp bila ada yang kurang jelas.</p>
                </div>
                <ul class="divide-y divide-line border-y border-line">
                    @foreach ($rules as $rule)
                        <li class="flex gap-3 py-3.5"><x-lucide-check class="mt-0.5 size-5 shrink-0 text-primary" />{{ $rule }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Lokasi --}}
    <section id="lokasi" class="scroll-mt-20 border-t border-line">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[1fr_1.4fr]">
            <div>
                <h2 class="text-[1.75rem] font-extrabold tracking-tight">Lokasi</h2>
                <p class="mt-3 flex max-w-md gap-2 text-ink-soft"><x-lucide-map-pin class="mt-0.5 size-5 shrink-0" />{{ kost('alamat') }}</p>
                @if (kost('jam_survei'))
                    <p class="mt-3 flex max-w-md gap-2 text-ink-soft"><x-lucide-clock class="mt-0.5 size-5 shrink-0" />Survei: {{ kost('jam_survei') }}</p>
                @endif
                @if ($mapsLink)
                    <a href="{{ $mapsLink }}" target="_blank" rel="noopener" class="btn btn-outline mt-6"><x-lucide-navigation />Buka di Google Maps</a>
                @endif
            </div>
            @if (kost('maps_embed'))
                <iframe src="{{ kost('maps_embed') }}" title="Peta lokasi {{ kost('nama') }}" class="h-80 w-full rounded-2xl border border-line" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            @else
                <div class="grid h-80 place-items-center rounded-2xl border border-dashed border-line bg-mist px-6 text-center text-sm text-ink-soft">
                    <div>
                        <x-lucide-map class="mx-auto size-8" stroke-width="1.25" />
                        <p class="mt-2">Peta tampil di sini setelah pemilik mengisi embed Google Maps di Pengaturan.</p>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Ajakan akhir --}}
    <section class="border-t border-line bg-primary text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-4 py-12 sm:px-6">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight">Mau lihat kamarnya langsung?</h2>
                <p class="mt-1 text-white/80">Atur jadwal survei. Pemilik akan mengonfirmasi lewat WhatsApp.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('booking.create') }}" class="btn bg-white text-primary hover:bg-primary-soft">Booking survei</a>
                <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" class="btn border-white/40 text-white hover:bg-white/10"><x-lucide-message-circle />WhatsApp</a>
            </div>
        </div>
    </section>
</x-layouts.public>
