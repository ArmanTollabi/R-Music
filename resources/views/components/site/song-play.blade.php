{{-- دکمه‌ی پخش صفحه‌ی آهنگ: صدا را موتور پخش سراسری پخش می‌کند، پس هنگام گشتن در سایت قطع نمی‌شود. داده: App\View\Components\Site\SongPlay ، رفتار: modules/song-play.js --}}
<div
    class="song-play"
    data-song-play
    data-track="{{ $track }}"
    data-label-play="{{ __('site.radio.play') }}"
    data-label-pause="{{ __('site.radio.pause') }}"
>
    <button type="button" class="radio__btn radio__btn--main song-play__button" data-sp-toggle aria-label="{{ __('site.radio.play') }}">
        <svg data-icon-play width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
        <svg data-icon-pause width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" hidden><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
    </button>

    <div class="radio__seek song-play__seek">
        <span class="radio__time" data-sp-current dir="ltr">{{ __('site.radio.unknown_time') }}</span>
        <input type="range" class="radio__range" min="0" max="100" step="1" value="0" disabled aria-label="{{ __('site.radio.seek') }}" data-sp-seek>
        <span class="radio__time" data-sp-duration dir="ltr">{{ __('site.radio.unknown_time') }}</span>
    </div>
</div>
