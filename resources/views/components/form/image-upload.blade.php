@php
    $describedBy = collect([
        $hint ? $name.'-hint' : null,
        $errors->has($tokenName) ? $name.'-error' : null,
    ])->filter()->implode(' ');
@endphp

{{-- منطق برش و آپلود در resources/js/modules/image-upload.js است. --}}
<div
    class="form-group image-upload"
    data-image-upload
    data-aspect="{{ $aspect }}"
    data-size="{{ $size }}"
    data-upload-url="{{ route('admin.uploads.images') }}"
>
    <span class="field-label" id="{{ $name }}-label">{{ $label }}</span>

    <div class="image-upload__row">
        <div class="image-upload__preview">
            <img
                src="{{ $previewUrl }}"
                alt=""
                class="image-upload__img"
                data-image-preview
                @if (! $previewUrl) hidden @endif
            >
            <span class="image-upload__placeholder" data-image-placeholder @if ($previewUrl) hidden @endif>
                {{ __('admin.image.none') }}
            </span>
        </div>

        <div class="image-upload__controls">
            <button type="button" class="btn btn-secondary" data-image-choose aria-describedby="{{ $describedBy }}">
                {{ __('admin.image.choose') }}
            </button>
            <button type="button" class="btn btn-secondary" data-image-clear @if (! $previewUrl) hidden @endif>
                {{ __('admin.image.remove') }}
            </button>
            <p class="image-upload__status" role="status" aria-live="polite" data-image-status></p>
        </div>
    </div>

    <input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp" tabindex="-1" aria-labelledby="{{ $name }}-label" data-image-input>
    <input type="hidden" name="{{ $tokenName }}" value="{{ old($tokenName) }}" data-image-token>
    <input type="hidden" name="{{ $removeName }}" value="{{ old($removeName) }}" data-image-remove>

    @if ($hint)
        <p id="{{ $name }}-hint" class="field-hint">{{ $hint }}</p>
    @endif

    @error($tokenName)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @enderror
</div>
