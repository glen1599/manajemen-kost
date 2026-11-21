{{-- Kolom input dengan label, teks bantu, dan pesan error. Atribut lain diteruskan ke <input>. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'prefix' => null])

@php
    $id = $attributes->get('id', str_replace(['[', ']'], ['-', ''], $name));
    $hasError = $errors->has($name);
@endphp

<div>
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    @if ($type === 'file')
        {{-- Tombol unggah sendiri agar teksnya berbahasa Indonesia di semua browser. --}}
        <div x-data="{ files: '' }">
            <input id="{{ $id }}" name="{{ $name }}" type="file" class="peer sr-only"
                   x-on:change="files = Array.from($event.target.files).map((file) => file.name).join(', ')"
                   @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($help) aria-describedby="{{ $id }}-help" @endif
                   {{ $attributes->except(['id', 'class']) }}>
            <label for="{{ $id }}" @class([
                'input flex h-auto min-h-11 cursor-pointer items-center gap-3 py-1.5 peer-focus-visible:border-primary peer-focus-visible:ring-3 peer-focus-visible:ring-primary-soft',
                'input-error' => $hasError,
            ])>
                <span class="btn btn-outline btn-sm pointer-events-none shrink-0"><x-lucide-upload />Pilih berkas</span>
                <span class="min-w-0 truncate text-sm text-ink-soft" x-text="files || 'Belum ada berkas dipilih'">Belum ada berkas dipilih</span>
            </label>
        </div>
    @else
        <div class="relative">
            @if ($prefix)
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-[15px] text-ink-soft">{{ $prefix }}</span>
            @endif
            <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
                   @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($help) aria-describedby="{{ $id }}-help" @endif
                   {{ $attributes->except('id')->class([
                       'input',
                       'pl-10' => $prefix,
                       'input-error' => $hasError,
                   ]) }}>
        </div>
    @endif
    @error($name)
        <p id="{{ $id }}-error" class="error">{{ $message }}</p>
    @else
        @if ($help)
            <p id="{{ $id }}-help" class="help">{{ $help }}</p>
        @endif
    @enderror
</div>
