<x-layouts.tenant title="Ajukan keluhan">
    <a href="{{ route('penyewa.keluhan.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-soft hover:text-primary"><x-lucide-arrow-left class="size-4" />Keluhan saya</a>
    <h1 class="mt-4 text-2xl font-extrabold tracking-tight">Ajukan keluhan</h1>

    <form method="POST" action="{{ route('penyewa.keluhan.store') }}" enctype="multipart/form-data" class="panel mt-6 space-y-5 p-5">
        @csrf
        <x-input name="title" label="Apa masalahnya?" required maxlength="120" placeholder="Kran kamar mandi bocor" />
        <x-textarea name="description" label="Jelaskan lebih detail" rows="4" required help="Sejak kapan, di bagian mana, dan seberapa parah." />
        <x-input type="file" name="photo" label="Foto (opsional)" accept="image/jpeg,image/png,image/webp" capture="environment"
                 help="Foto membantu pemilik menyiapkan perbaikan. JPG, PNG, atau WebP, maksimal 4 MB." />
        <button type="submit" class="btn btn-primary w-full">Kirim keluhan</button>
    </form>
</x-layouts.tenant>
