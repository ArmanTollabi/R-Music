{{-- منطق آپلود، درصد، لغو، تغییر و حذف در resources/js/modules/audio-upload.js است. --}}
<div
    class="form-group audio-upload"
    data-audio-upload
    data-upload-url="{{ route('admin.uploads.audio') }}"
    data-has-saved="{{ $hasSaved ? '1' : '0' }}"
    data-msg-type="{{ __('admin.audio.error_type') }}"
    data-max-bytes="{{ \App\Http\Requests\Admin\AudioUploadRequest::MAX_KB * 1024 }}"
    data-msg-size="{{ __('admin.audio.error_size', ['max' => \App\Support\Persian::digits(\App\Http\Requests\Admin\AudioUploadRequest::MAX_KB / 1024)]) }}"
    data-msg-failed="{{ __('admin.audio.error_failed') }}"
    data-msg-cancelled="{{ __('admin.audio.cancelled') }}"
    data-msg-wait="{{ __('admin.audio.wait_upload') }}"
    data-msg-ready="{{ __('admin.audio.ready') }}"
    data-msg-removed="{{ __('admin.audio.removed') }}"
    data-msg-uploaded-name="{{ __('admin.audio.uploaded_file') }}"
>
    <span class="field-label" id="{{ $name }}-label">{{ $label }}</span>

    {{-- بدون فایل --}}
    <div class="audio-upload__panel" data-panel="empty" @if ($state !== 'empty') hidden @endif>
        <button type="button" class="btn btn-secondary" data-audio-choose>{{ __('admin.audio.choose') }}</button>
    </div>

    {{-- در حال آپلود --}}
    <div class="audio-upload__panel" data-panel="uploading" hidden>
        <p class="audio-upload__name" dir="auto"><bdi data-audio-uploading-name></bdi></p>
        <div class="audio-upload__progress">
            <progress max="100" value="0" aria-labelledby="{{ $name }}-label" data-audio-progress></progress>
            <span class="audio-upload__percent" data-audio-percent aria-hidden="true">۰٪</span>
        </div>
        <button type="button" class="btn btn-secondary btn-compact" data-audio-cancel>{{ __('admin.audio.cancel') }}</button>
    </div>

    {{-- فایل آماده --}}
    <div class="audio-upload__panel" data-panel="ready" @if ($state !== 'ready') hidden @endif>
        <p class="audio-upload__name" dir="auto"><bdi data-audio-name>{{ $fileName }}</bdi></p>
        <p class="field-hint" data-audio-size data-template="{{ __('admin.audio.size', ['size' => ':size']) }}">@if ($size !== null){{ __('admin.audio.size', ['size' => \App\Support\Persian::megabytes($size)]) }}@endif</p>
        <audio controls preload="none" class="audio-upload__player" data-audio-player @if ($url) src="{{ $url }}" @endif></audio>
        <div class="audio-upload__actions">
            <button type="button" class="btn btn-secondary btn-compact" data-audio-choose>{{ __('admin.audio.replace') }}</button>
            <button type="button" class="btn btn-danger btn-compact" data-audio-delete>{{ __('admin.audio.delete') }}</button>
        </div>
    </div>

    <p class="image-upload__status" role="status" aria-live="polite" data-audio-status></p>

    <input type="file" class="sr-only" accept="audio/mpeg,.mp3" tabindex="-1" aria-labelledby="{{ $name }}-label" data-audio-input>
    <input type="hidden" name="{{ $tokenName }}" value="{{ old($tokenName) }}" data-audio-token>
    <input type="hidden" name="{{ $removeName }}" value="{{ old($removeName) }}" data-audio-remove>

    @error($tokenName)
        <p class="field-error">{{ $message }}</p>
    @enderror
</div>
