@php($activeContract = $room->contracts->first(fn ($contract) => $contract->isActive()))

<x-layouts.admin :title="$room->name">
    <x-page-header :title="$room->name" :description="$room->code.' · Lantai '.$room->floor.' · '.$room->size" :back="route('admin.kamar.index')" back-label="Semua kamar">
        <x-slot:badge><x-badge :color="$room->status->color()">{{ $room->status->label() }}</x-badge></x-slot:badge>
        <x-slot:actions>
            @if ($room->isAvailable())
                <a href="{{ route('admin.kontrak.create', ['kamar' => $room->id]) }}" class="btn btn-primary"><x-lucide-file-plus />Buat kontrak</a>
            @endif
            <a href="{{ route('admin.kamar.edit', $room) }}" class="btn btn-outline"><x-lucide-pencil />Ubah</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
        <div class="space-y-6">
            {{-- Foto --}}
            <section class="panel p-5">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="font-bold">Foto kamar</h2>
                    <p class="text-sm text-ink-soft">Foto pertama menjadi foto utama di halaman promosi.</p>
                </div>

                @if ($room->photos->isEmpty())
                    <p class="mt-4 rounded-lg bg-mist px-4 py-6 text-center text-sm text-ink-soft">Belum ada foto. Kamar dengan foto jauh lebih menarik bagi calon penyewa.</p>
                @else
                    <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($room->photos as $photo)
                            <li class="group relative overflow-hidden rounded-xl border border-line">
                                <img src="{{ $photo->url() }}" alt="Foto {{ $room->name }} {{ $loop->iteration }}" class="aspect-[4/3] w-full object-cover" loading="lazy">
                                @if ($loop->first)
                                    <span class="absolute top-2 left-2 rounded-full bg-white px-2 py-0.5 text-xs font-bold text-primary shadow-soft">Foto utama</span>
                                @endif
                                <div class="flex items-center justify-between gap-1 border-t border-line bg-white px-2 py-1.5">
                                    @unless ($loop->first)
                                        <form method="POST" action="{{ route('admin.kamar.foto.utama', [$room, $photo]) }}">
                                            @csrf @method('PATCH')
                                            <button class="rounded px-1.5 py-1 text-xs font-semibold text-ink-soft hover:text-primary">Jadikan utama</button>
                                        </form>
                                    @else
                                        <span></span>
                                    @endunless
                                    <form method="POST" action="{{ route('admin.kamar.foto.destroy', [$room, $photo]) }}" x-data @submit="if (! confirm('Hapus foto ini?')) $event.preventDefault()">
                                        @csrf @method('DELETE')
                                        <button class="rounded p-1 text-ink-soft hover:text-danger" title="Hapus foto"><x-lucide-trash-2 class="size-4" /><span class="sr-only">Hapus foto</span></button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <form method="POST" action="{{ route('admin.kamar.foto.store', $room) }}" enctype="multipart/form-data" class="mt-5 flex flex-wrap items-end gap-3 border-t border-line pt-5">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <x-input type="file" name="photos[]" id="photos" label="Tambah foto" multiple accept="image/jpeg,image/png,image/webp"
                                 help="JPG, PNG, atau WebP. Maksimal {{ \App\Http\Requests\Admin\RoomPhotoRequest::MAX_FILES }} foto sekaligus, masing-masing 4 MB." />
                        @error('photos')<p class="error">{{ $message }}</p>@enderror
                        @error('photos.*')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn btn-outline"><x-lucide-upload />Unggah</button>
                </form>
            </section>

            {{-- Riwayat penghuni --}}
            <section class="panel">
                <h2 class="border-b border-line px-5 py-4 font-bold">Riwayat penghuni</h2>
                @if ($room->contracts->isEmpty())
                    <p class="px-5 py-6 text-sm text-ink-soft">Kamar ini belum pernah disewa.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($room->contracts as $contract)
                            <li>
                                <a href="{{ route('admin.kontrak.show', $contract) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 hover:bg-mist/60">
                                    <div>
                                        <p class="font-semibold">{{ $contract->tenant->full_name }}</p>
                                        <p class="text-sm text-ink-soft">{{ $contract->start_date->translatedFormat('j M Y') }} – {{ ($contract->ended_at ?? $contract->end_date)->translatedFormat('j M Y') }}</p>
                                    </div>
                                    <x-badge :color="$contract->status->color()">{{ $contract->status->label() }}</x-badge>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <section class="panel p-5">
                <p class="text-sm text-ink-soft">Harga per bulan</p>
                <p class="num mt-1 text-2xl font-extrabold">@rupiah($room->monthly_price)</p>

                @if ($activeContract)
                    <div class="mt-4 border-t border-line pt-4">
                        <p class="text-sm text-ink-soft">Penghuni saat ini</p>
                        <a href="{{ route('admin.penyewa.show', $activeContract->tenant) }}" class="mt-1 block font-semibold hover:text-primary">{{ $activeContract->tenant->full_name }}</a>
                        <p class="text-sm text-ink-soft">Sampai {{ $activeContract->end_date->translatedFormat('j F Y') }}</p>
                    </div>
                @endif
            </section>

            <section class="panel p-5">
                <h2 class="font-bold">Fasilitas</h2>
                @if ($room->facilities->isEmpty())
                    <p class="mt-2 text-sm text-ink-soft">Belum dipilih.</p>
                @else
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($room->facilities as $facility)
                            <li class="flex items-center gap-2.5"><x-dynamic-component :component="'lucide-'.$facility->icon" class="size-[18px] text-primary" />{{ $facility->name }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($room->description)
                <section class="panel p-5">
                    <h2 class="font-bold">Deskripsi</h2>
                    <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-ink-soft">{{ $room->description }}</p>
                </section>
            @endif

            @if ($room->contracts->isEmpty())
                <x-confirm-button :action="route('admin.kamar.destroy', $room)" :confirm="'Hapus '.$room->name.'? Semua fotonya ikut terhapus.'" class="btn-ghost btn-sm text-danger hover:bg-danger-soft hover:text-danger">
                    <x-lucide-trash-2 />Hapus kamar
                </x-confirm-button>
            @endif
        </aside>
    </div>
</x-layouts.admin>
