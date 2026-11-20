@props(['name', 'label', 'value' => null, 'help' => null, 'rows' => 3])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
@endphp

<div>
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
              {{ $attributes->except('id')->class(['input h-auto py-2.5 leading-relaxed', 'input-error' => $hasError]) }}>{{ old($name, $value) }}</textarea>
    @error($name)
        <p id="{{ $id }}-error" class="error">{{ $message }}</p>
    @else
        @if ($help)
            <p class="help">{{ $help }}</p>
        @endif
    @enderror
</div>
