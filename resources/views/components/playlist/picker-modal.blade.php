@props(['song'])

{{-- مودال «افزودن به پلی‌لیست» در صفحه‌ی آهنگ. منطق: resources/js/modules/playlist-picker.js (ساخت پلی‌لیست تازه از مودال x-playlist.form-modal). --}}
<dialog
    id="playlist-picker"
    class="modal modal--wide picker"
    aria-labelledby="picker-title"
    data-list-url="{{ route('dashboard.playlists.picker', $song) }}"
    data-add-template="{{ route('dashboard.playlists.songs.store', ['playlist' => '__SLUG__', 'song' => $song]) }}"
    data-login-url="{{ route('login') }}"
    data-msg-loading="{{ __('site.playlists.picker_loading') }}"
    data-msg-error="{{ __('site.playlists.error') }}"
    data-msg-created="{{ __('site.playlists.picker_created') }}"
>
    <div class="modal__body">
        <div class="playlist-form__head">
            <div>
                <h2 id="picker-title" class="modal__title">{{ __('site.playlists.picker_title') }}</h2>
                <p class="picker__song">{{ $song->title }}</p>
            </div>
            <button type="button" class="playlist-form__close" data-picker-close aria-label="{{ __('site.playlists.close') }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <button type="button" class="picker__create" data-picker-create>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            {{ __('site.playlists.picker_create') }}
        </button>

        <p class="picker__loading" data-picker-loading hidden>{{ __('site.playlists.picker_loading') }}</p>
        <p class="picker__empty" data-picker-empty hidden>{{ __('site.playlists.picker_empty') }}</p>

        <ul class="picker__list" role="list" data-picker-list></ul>

        <p class="composer__status" role="status" aria-live="polite" data-picker-status></p>

        <div class="modal__actions">
            <a href="{{ route('dashboard.playlists.index') }}" class="btn btn-secondary">{{ __('site.playlists.picker_manage') }}</a>
            <button type="button" class="btn btn-primary" data-picker-close>{{ __('site.playlists.picker_done') }}</button>
        </div>
    </div>
</dialog>
