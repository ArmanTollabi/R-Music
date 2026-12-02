{{--
    مودال مشترک ساخت و ویرایش پلی‌لیست (داشبورد و صفحه‌ی آهنگ).
    باز کردن: هر عنصر با data-playlist-open (data-mode="create|edit") یا رویداد playlist:open. منطق: resources/js/modules/playlist-form.js
    نتیجه: رویداد playlist:saved روی document.
--}}
@once
<dialog
    id="playlist-form-modal"
    class="modal modal--wide playlist-modal"
    aria-labelledby="playlist-form-title"
    data-store-url="{{ route('dashboard.playlists.store') }}"
    data-login-url="{{ route('login') }}"
    data-title-create="{{ __('site.playlists.create_title') }}"
    data-title-edit="{{ __('site.playlists.edit_title') }}"
    data-save-create="{{ __('site.playlists.create_submit') }}"
    data-save-edit="{{ __('site.playlists.edit_submit') }}"
    data-msg-saving="{{ __('site.playlists.saving') }}"
    data-msg-error="{{ __('site.playlists.error') }}"
>
    <form class="modal__body playlist-form" data-playlist-form novalidate>
        <div class="playlist-form__head">
            <h2 id="playlist-form-title" class="modal__title" data-playlist-form-title></h2>
            <button type="button" class="playlist-form__close" data-playlist-close aria-label="{{ __('site.playlists.close') }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <div class="playlist-form__layout">
            {{-- کاور: همان جریان آپلود + برش مودال برش تصویر (image-upload.js) --}}
            <div
                class="image-upload playlist-form__cover"
                data-image-upload
                data-aspect="1"
                data-size="800"
                data-upload-url="{{ route('dashboard.avatar.upload') }}"
            >
                <span class="field-label" id="playlist-cover-label">{{ __('site.playlists.fields.cover') }}</span>
                <div class="playlist-form__cover-box">
                    <button type="button" class="playlist-form__cover-button" data-image-choose aria-describedby="playlist-cover-hint">
                        <img src="" alt="" class="image-upload__img" data-image-preview hidden>
                        <span class="playlist-form__cover-empty" data-image-placeholder>
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5L5 21"/></svg>
                            <span>{{ __('site.playlists.cover_choose') }}</span>
                        </span>
                    </button>
                </div>
                <button type="button" class="btn btn-secondary btn-compact" data-image-clear hidden>{{ __('site.playlists.cover_remove') }}</button>
                <p id="playlist-cover-hint" class="field-hint">{{ __('site.playlists.cover_hint') }}</p>
                <p class="image-upload__status" role="status" aria-live="polite" data-image-status></p>
                <input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp" tabindex="-1" aria-labelledby="playlist-cover-label" data-image-input>
                <input type="hidden" data-image-token>
                <input type="hidden" data-image-remove>
                <p class="field-error" role="alert" data-error-for="cover_token" hidden></p>
            </div>

            <div class="playlist-form__fields">
                <div class="form-group">
                    <label for="playlist-title" class="field-label">{{ __('site.playlists.fields.title') }}</label>
                    <input id="playlist-title" name="title" type="text" class="field" maxlength="{{ \App\Http\Requests\Dashboard\PlaylistRequest::TITLE_MAX }}" required autocomplete="off" placeholder="{{ __('site.playlists.title_placeholder') }}" data-field="title">
                    <p class="field-error" role="alert" data-error-for="title" hidden></p>
                </div>

                <div class="form-group">
                    <label for="playlist-description" class="field-label">{{ __('site.playlists.fields.description') }} <span class="field-optional">({{ __('site.playlists.optional') }})</span></label>
                    <textarea id="playlist-description" name="description" class="field" rows="3" maxlength="{{ \App\Http\Requests\Dashboard\PlaylistRequest::DESCRIPTION_MAX }}" data-field="description"></textarea>
                    <p class="field-error" role="alert" data-error-for="description" hidden></p>
                </div>

                <fieldset class="visibility">
                    <legend class="field-label">{{ __('site.playlists.fields.visibility') }}</legend>
                    <div class="visibility__options">
                        <label class="visibility__option">
                            <input type="radio" name="visibility" value="private" class="sr-only" checked data-field="visibility">
                            <span class="visibility__box">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                <span class="visibility__text">
                                    <strong>{{ __('enums.playlist_visibility.private') }}</strong>
                                    <small>{{ __('site.playlists.visibility_private_hint') }}</small>
                                </span>
                            </span>
                        </label>
                        <label class="visibility__option">
                            <input type="radio" name="visibility" value="public" class="sr-only" data-field="visibility">
                            <span class="visibility__box">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
                                <span class="visibility__text">
                                    <strong>{{ __('enums.playlist_visibility.public') }}</strong>
                                    <small>{{ __('site.playlists.visibility_public_hint') }}</small>
                                </span>
                            </span>
                        </label>
                    </div>
                    <p class="field-error" role="alert" data-error-for="visibility" hidden></p>
                </fieldset>
            </div>
        </div>

        <p class="composer__status" role="status" aria-live="polite" data-playlist-status></p>

        <div class="modal__actions">
            <button type="submit" class="btn btn-primary" data-playlist-save></button>
            <button type="button" class="btn btn-secondary" data-playlist-close>{{ __('site.playlists.cancel') }}</button>
        </div>
    </form>
</dialog>
<x-image-crop-modal />
@endonce
