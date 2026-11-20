<x-layouts.admin title="Dashboard">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h1 class="text-2xl font-extrabold tracking-tight">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="text-sm text-ink-soft">{{ now()->translatedFormat('l, j F Y') }}</p>
    </div>

    <div class="panel mt-6 p-6 sm:p-8">
        <x-lucide-door-open class="size-8 text-primary" />
        <h2 class="mt-4 text-lg font-bold">Ringkasan kost akan tampil di sini</h2>
        <p class="mt-1 max-w-prose text-ink-soft">Okupansi, pendapatan bulan ini, tunggakan, booking baru, dan keluhan terbuka muncul setelah data kamar dan kontrak sewa terisi.</p>
    </div>
</x-layouts.admin>
