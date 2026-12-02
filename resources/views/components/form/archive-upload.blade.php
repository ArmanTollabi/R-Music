{{-- منطق آپلود تکه‌تکه، درصد، لغو، تغییر و حذف در resources/js/modules/archive-upload.js است. --}}
@php
    $max = \App\Services\ChunkedUpload::MAX_BYTES;
@endphp
<div
    class="form-group audio-upload archive-upload"
    data-archive-upload
    data-upload-url="{{ route('admin.uploads.archive') }}"
    data-chunk-bytes="{{ \App\Services\ChunkedUpload::CHUNK_BYTES }}"
    data-max-bytes="{{ $max }}"
    data-has-saved="{{ $hasSaved ? '1' : '0' }}"
    data-msg-type="{{ __('admin.archive.error_type') }}"
    data-msg-size="{{ __('admin.archive.error_size', ['max' => \App\Support\Persian::digits((int) ($max / 1048576))]) }}"
    data-msg-failed="{{ __('admin.archive.error_failed') }}"
    data-msg-cancelled="{{ __('admin.audio.cancelled') }}"
    data-msg-wait="{{ __('admin.audio.wait_upload') }}"
    data-msg-ready="{{ __('admin.archive.ready') }}"
    data-msg-removed="{{ __('admin.archive.removed') }}"
>
    <span class="field-label" id="{{ $name }}-label">{{ $label }}</span>

    <div class="audio-upload__panel" data-panel="empty" @if ($state !== 'empty') hidden @endif>
        <button type="button" class="btn btn-secondary" data-archive-choose>{{ __('admin.archive.choose') }}</button>
        <p class="field-hint">{{ __('admin.archive.hint', ['max' => \App\Support\Persian::digits((int) ($max / 1048576))]) }}</p>
    </div>

    <div class="audio-upload__panel" data-panel="uploading" hidden>
        <p class="audio-upload__name" dir="auto"><bdi data-archive-uploading-name></bdi></p>
        <div class="audio-upload__progress">
            <progress max="100" value="0" aria-labelledby="{{ $name }}-label" data-archive-progress></progress>
            <span class="audio-upload__percent" data-archive-percent aria-hidden="true">۰٪</span>
        </div>
        <p class="field-hint" data-archive-detail></p>
        <button type="button" class="btn btn-secondary btn-compact" data-archive-cancel>{{ __('admin.audio.cancel') }}</button>
    </div>

    <div class="audio-upload__panel" data-panel="ready" @if ($state !== 'ready') hidden @endif>
        <p class="audio-upload__name" dir="auto"><bdi data-archive-name>{{ $fileName }}</bdi></p>
        <p class="field-hint" data-archive-size data-template="{{ __('admin.audio.size', ['size' => ':size']) }}">@if ($size !== null){{ __('admin.audio.size', ['size' => \App\Support\Persian::megabytes($size)]) }}@endif</p>
        <div class="audio-upload__actions">
            <button type="button" class="btn btn-secondary btn-compact" data-archive-choose>{{ __('admin.audio.replace') }}</button>
            <button type="button" class="btn btn-danger btn-compact" data-archive-delete>{{ __('admin.audio.delete') }}</button>
        </div>
    </div>

    <p class="image-upload__status" role="status" aria-live="polite" data-archive-status></p>

    <input type="file" class="sr-only" accept=".zip,.rar,application/zip,application/x-rar-compressed,application/vnd.rar" tabindex="-1" aria-labelledby="{{ $name }}-label" data-archive-input>
    <input type="hidden" name="{{ $tokenName }}" value="{{ old($tokenName) }}" data-archive-token>
    <input type="hidden" name="{{ $removeName }}" value="{{ old($removeName) }}" data-archive-remove>

    @error($tokenName)
        <p class="field-error">{{ $message }}</p>
    @enderror
</div>
