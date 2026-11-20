<x-layouts.tenant title="Beranda">
    <p class="text-sm text-ink-soft">Halo,</p>
    <h1 class="text-2xl font-extrabold tracking-tight">{{ auth()->user()->name }}</h1>

    <div class="panel mt-6 p-5">
        <x-lucide-receipt class="size-7 text-primary" />
        <h2 class="mt-3 font-bold">Belum ada tagihan</h2>
        <p class="mt-1 text-sm text-ink-soft">Tagihan bulanan, status pembayaran, dan pengumuman dari pemilik kost akan tampil di halaman ini.</p>
    </div>
</x-layouts.tenant>
