@props([
    'name',
    'label',
    'currentUrl' => null,
    'removeName' => null,
    'accept' => 'image/jpeg,image/png,image/webp',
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

    @if ($currentUrl)
        <img src="{{ $currentUrl }}" alt="" class="file-preview" width="96" height="96" loading="lazy">
    @endif

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="file"
        accept="{{ $accept }}"
        @if ($errors->has($name)) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class(['field', 'field--file', 'field--invalid' => $errors->has($name)]) }}
    >

    @if ($currentUrl && $removeName)
        <label class="check">
            <input type="checkbox" name="{{ $removeName }}" value="1" @checked(old($removeName))>
            <span>{{ __('admin.remove_image') }}</span>
        </label>
    @endif

    @if ($hint)
        <p id="{{ $name }}-hint" class="field-hint">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @enderror
</div>
