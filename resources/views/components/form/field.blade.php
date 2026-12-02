@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'autocomplete' => null,
    'required' => true,
    'hint' => null,
])

@php
    $isPassword = $type === 'password';
    $describedBy = collect([
        $hint ? $name.'-hint' : null,
        $errors->has($name) ? $name.'-error' : null,
    ])->filter()->implode(' ');
@endphp

<div class="form-group">
    <label for="{{ $name }}" class="field-label">{{ $label }}</label>

    <div class="field-wrap">
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ $isPassword ? '' : old($name, $value) }}"
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @required($required)
            @if ($errors->has($name)) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->class(['field', 'field--invalid' => $errors->has($name), 'field--password' => $isPassword]) }}
        >

        @if ($isPassword)
            <button
                type="button"
                class="field-toggle"
                data-password-toggle
                aria-controls="{{ $name }}"
                aria-pressed="false"
                aria-label="{{ __('auth.show_password') }}"
                data-label-show="{{ __('auth.show_password') }}"
                data-label-hide="{{ __('auth.hide_password') }}"
            >
                <span data-icon-show aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </span>
                <span data-icon-hide aria-hidden="true" hidden>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.5 10.5 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.7 9.7 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M1 1l22 22"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>
                </span>
            </button>
        @endif
    </div>

    @if ($hint)
        <p id="{{ $name }}-hint" class="field-hint">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @enderror
</div>
