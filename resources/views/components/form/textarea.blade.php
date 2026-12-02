@props([
    'name',
    'label',
    'value' => null,
    'rows' => 5,
    'required' => false,
    'hint' => null,
])

@php
    $describedBy = collect([
        $hint ? $name.'-hint' : null,
        $errors->has($name) ? $name.'-error' : null,
    ])->filter()->implode(' ');
@endphp

<div class="form-group">
    <label for="{{ $name }}" class="field-label">{{ $label }}</label>

    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        @if ($errors->has($name)) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class(['field', 'field--textarea', 'field--invalid' => $errors->has($name)]) }}
    >{{ old($name, $value) }}</textarea>

    @if ($hint)
        <p id="{{ $name }}-hint" class="field-hint">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @enderror
</div>
