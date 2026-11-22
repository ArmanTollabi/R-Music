@props(['user'])

{{-- آواتار با آپلود ایجکسی: انتخاب، برش، آپلود و ذخیره‌ی خودکار. منطق در resources/js/modules/image-upload.js --}}
<div
    class="avatar-upload"
    data-image-upload
    data-aspect="1"
    data-size="400"
    data-upload-url="{{ route('dashboard.avatar.upload') }}"
    data-autosave-url="{{ route('dashboard.avatar.update') }}"
>
    <button type="button" class="avatar-upload__circle" data-image-choose aria-label="{{ __('site.account.avatar_change') }}">
        <img
            src="{{ $user->avatarUrl() }}"
            alt=""
            class="avatar-upload__img"
            width="160"
            height="160"
            data-image-preview
            @if (! $user->avatarUrl()) hidden @endif
        >
        <span class="avatar-upload__placeholder" data-image-placeholder @if ($user->avatarUrl()) hidden @endif aria-hidden="true">
            {{ mb_substr($user->name, 0, 1) }}
        </span>
        <span class="avatar-upload__overlay" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
            <span>{{ __('site.account.avatar_change') }}</span>
        </span>
        <span class="avatar-upload__spinner" aria-hidden="true"></span>
    </button>

    <div class="avatar-upload__side">
        <p class="avatar-upload__title">{{ __('site.account.avatar') }}</p>
        <p class="field-hint">{{ __('site.account.avatar_hint') }}</p>
        <button type="button" class="btn btn-secondary btn-compact" data-image-clear @if (! $user->avatarUrl()) hidden @endif>
            {{ __('site.account.avatar_remove') }}
        </button>
        <p class="image-upload__status" role="status" aria-live="polite" data-image-status></p>
    </div>

    <input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp" tabindex="-1" aria-label="{{ __('site.account.avatar') }}" data-image-input>
    <input type="hidden" data-image-token>
    <input type="hidden" data-image-remove>
</div>
