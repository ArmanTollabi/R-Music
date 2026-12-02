@props([
    'name',
    'label',
    'current' => null,
    'removeName',
])

@php
    $message = $errors->first($name);
@endphp

<div class="form-group audio-field">
    <label for="{{ $name }}" class="field-label">{{ $label }}</label>

    @if ($current)
        <div class="audio-field__current">
            <audio controls preload="none" src="{{ $current->url() }}" class="audio-field__player"></audio>
            <p class="field-hint">{{ __('admin.audio.size', ['size' => \App\Support\Persian::megabytes($current->size_bytes)]) }}</p>
            <input type="hidden" name="{{ $removeName }}" value="0">
            <label class="check">
                <input type="checkbox" name="{{ $removeName }}" value="1" @checked(old($removeName) === '1')>
                <span>{{ __('admin.audio.remove') }}</span>
            </label>
        </div>
    @endif

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="file"
        accept="audio/mpeg,.mp3"
        @if ($message) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        @class(['field', 'field--file', 'field--invalid' => $message !== ''])
    >

    @if ($current)
        <p class="field-hint">{{ __('admin.audio.replace_hint') }}</p>
    @endif

    @if ($message)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @endif
</div>
