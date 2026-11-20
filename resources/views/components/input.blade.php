{{-- Kolom input dengan label, teks bantu, dan pesan error. Atribut lain diteruskan ke <input>. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'prefix' => null])

@php
    $id = $attributes->get('id', str_replace(['[', ']'], ['-', ''], $name));
    $hasError = $errors->has($name);
@endphp

<div>
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    <div class="relative">
        @if ($prefix)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-[15px] text-ink-soft">{{ $prefix }}</span>
        @endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
               @if ($type !== 'file') value="{{ old($name, $value) }}" @endif
               @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($help) aria-describedby="{{ $id }}-help" @endif
               {{ $attributes->except('id')->class([
                   'input',
                   'pl-10' => $prefix,
                   'input-error' => $hasError,
                   'h-auto py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-mist file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-ink' => $type === 'file',
               ]) }}>
    </div>
    @error($name)
        <p id="{{ $id }}-error" class="error">{{ $message }}</p>
    @else
        @if ($help)
            <p id="{{ $id }}-help" class="help">{{ $help }}</p>
        @endif
    @enderror
</div>
