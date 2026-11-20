@csrf

<div class="space-y-8">
    <section class="grid gap-5 sm:grid-cols-2">
        <x-input name="code" label="Kode kamar" :value="$room->code" required maxlength="10" placeholder="K01" help="Dipakai di alamat halaman, misalnya /kamar/K01." />
        <x-input name="name" label="Nama kamar" :value="$room->name" required maxlength="60" placeholder="Kamar 1" />
        <x-input name="floor" label="Lantai" type="number" :value="$room->floor" required min="1" max="20" />
        <x-input name="size" label="Ukuran" :value="$room->size" required maxlength="30" placeholder="3 × 4 m" />
        <x-input name="monthly_price" label="Harga per bulan" prefix="Rp" inputmode="numeric" class="num"
                 :value="\App\Support\Rupiah::input($room->monthly_price)" required placeholder="800.000" />
    </section>

    <x-textarea name="description" label="Deskripsi" :value="$room->description" rows="4"
                help="Tampil di halaman promosi. Ceritakan kelebihan kamar ini, misalnya jendela menghadap taman." />

    <fieldset>
        <legend class="label">Fasilitas kamar</legend>
        @if ($facilities->isEmpty())
            <p class="help">Belum ada daftar fasilitas.</p>
        @else
            @php($checked = collect(old('facilities', $selectedFacilities))->map(fn ($id) => (int) $id))
            <div class="mt-1 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($facilities as $facility)
                    <label class="flex cursor-pointer items-center gap-3 rounded-[10px] border border-line px-3 py-2.5 text-sm has-checked:border-primary has-checked:bg-primary-soft">
                        <input type="checkbox" name="facilities[]" value="{{ $facility->id }}" class="size-4 accent-primary" @checked($checked->contains($facility->id))>
                        <x-dynamic-component :component="'lucide-'.$facility->icon" class="size-[18px] text-ink-soft" />
                        {{ $facility->name }}
                    </label>
                @endforeach
            </div>
        @endif
        @error('facilities.*')<p class="error">{{ $message }}</p>@enderror
    </fieldset>
</div>

<div class="mt-8 flex flex-wrap gap-3 border-t border-line pt-6">
    <button type="submit" class="btn btn-primary">{{ $submit }}</button>
    <a href="{{ $cancel }}" class="btn btn-outline">Batal</a>
</div>
