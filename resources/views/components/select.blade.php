{{-- Pilihan dropdown. $options: [nilai => label]. --}}
@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null])

@php
    $hasError = $errors->has($name);
    $current = (string) old($name, $value);
@endphp

<div>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}"
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
            {{ $attributes->class(['input select', 'input-error' => $hasError]) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @error($name)
        <p id="{{ $name }}-error" class="error">{{ $message }}</p>
    @else
        @if ($help)
            <p class="help">{{ $help }}</p>
        @endif
    @enderror
</div>
