@props(['title' => null, 'description' => null, 'image' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" :description="$description" :image="$image" />
</head>
<body class="min-h-screen">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lewati ke konten</a>

    <header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur-sm">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-4 sm:px-6">
            <a href="{{ route('beranda') }}" class="text-[17px] font-extrabold tracking-tight">{{ kost('nama') }}</a>

            <nav class="hidden items-center gap-7 text-sm font-medium text-ink-soft md:flex" aria-label="Menu utama">
                <a href="{{ route('kamar.index') }}" class="hover:text-primary">Kamar</a>
                <a href="{{ route('beranda') }}#fasilitas" class="hover:text-primary">Fasilitas</a>
                <a href="{{ route('beranda') }}#aturan" class="hover:text-primary">Aturan</a>
                <a href="{{ route('beranda') }}#lokasi" class="hover:text-primary">Lokasi</a>
            </nav>

            <div class="hidden items-center gap-2 md:flex">
                @auth
                    <a href="{{ auth()->user()->homeUrl() }}" class="btn btn-ghost btn-sm">Halaman saya</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Masuk</a>
                @endauth
                <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm">Booking survei</a>
            </div>

            <button type="button" class="btn btn-ghost btn-sm -mr-2 md:hidden" @click="open = !open" :aria-expanded="open" aria-controls="menu-hp">
                <x-lucide-menu x-show="!open" class="size-6" />
                <x-lucide-x x-show="open" x-cloak class="size-6" />
                <span class="sr-only">Buka menu</span>
            </button>
        </div>

        <nav id="menu-hp" x-show="open" x-cloak @click.outside="open = false" class="border-t border-line px-4 pt-2 pb-4 md:hidden" aria-label="Menu utama">
            <a href="{{ route('kamar.index') }}" class="block rounded-lg px-2 py-3 font-medium">Kamar</a>
            <a href="{{ route('booking.cek') }}" class="block rounded-lg px-2 py-3 font-medium">Cek status booking</a>
            <a href="{{ route('beranda') }}#fasilitas" @click="open = false" class="block rounded-lg px-2 py-3 font-medium">Fasilitas</a>
            <a href="{{ route('beranda') }}#aturan" @click="open = false" class="block rounded-lg px-2 py-3 font-medium">Aturan</a>
            <a href="{{ route('beranda') }}#lokasi" @click="open = false" class="block rounded-lg px-2 py-3 font-medium">Lokasi</a>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @auth
                    <a href="{{ auth()->user()->homeUrl() }}" class="btn btn-outline">Halaman saya</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline">Masuk</a>
                @endauth
                <a href="{{ route('booking.create') }}" class="btn btn-primary">Booking survei</a>
            </div>
        </nav>
    </header>

    <main id="konten">
        {{ $slot }}
    </main>

    <footer class="border-t border-line bg-mist">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 text-sm sm:px-6 md:grid-cols-3">
            <div>
                <p class="text-base font-extrabold">{{ kost('nama') }}</p>
                <p class="mt-2 max-w-xs text-ink-soft">{{ kost('tagline') }}</p>
            </div>
            <div class="text-ink-soft">
                <p class="mb-2 font-semibold text-ink">Alamat</p>
                <p class="flex gap-2"><x-lucide-map-pin class="mt-0.5 size-4 shrink-0" />{{ kost('alamat') }}</p>
            </div>
            <div class="text-ink-soft">
                <p class="mb-2 font-semibold text-ink">Kontak</p>
                <a href="{{ app(\App\Services\WhatsAppLinkBuilder::class)->toOwner() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 hover:text-primary">
                    <x-lucide-message-circle class="size-4" />WhatsApp {{ kost('whatsapp') }}
                </a>
                <a href="{{ route('booking.cek') }}" class="mt-2 flex items-center gap-2 hover:text-primary">
                    <x-lucide-search class="size-4" />Cek status booking
                </a>
            </div>
        </div>
        <div class="border-t border-line">
            <p class="mx-auto max-w-6xl px-4 py-5 text-xs text-ink-soft sm:px-6">&copy; {{ now()->year }} {{ kost('nama') }}</p>
        </div>
    </footer>
</body>
</html>
