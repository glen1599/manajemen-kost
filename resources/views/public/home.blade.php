<x-layouts.public>
    <section class="mx-auto max-w-6xl px-4 pt-12 pb-16 sm:px-6 sm:pt-20">
        <x-sample-tag />
        <h1 class="mt-4 max-w-3xl text-4xl leading-[1.1] font-extrabold tracking-tight sm:text-5xl">{{ config('kost.tagline') }}</h1>
        <p class="mt-4 flex items-center gap-2 text-ink-soft"><x-lucide-map-pin class="size-5 shrink-0" />{{ config('kost.alamat') }}</p>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="#kamar" class="btn btn-primary">Lihat kamar</a>
            <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" class="btn btn-outline"><x-lucide-message-circle />Tanya via WhatsApp</a>
        </div>
    </section>

    <section id="kamar" class="border-t border-line bg-mist">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <h2 class="text-2xl font-bold tracking-tight">Pilih kamar</h2>
            <p class="mt-2 max-w-prose text-ink-soft">Daftar 8 kamar lengkap dengan foto, harga, dan status ketersediaan sedang disiapkan.</p>
        </div>
    </section>
</x-layouts.public>
