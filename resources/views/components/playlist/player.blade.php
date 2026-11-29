@props(['tracks', 'playlist', 'compact' => false])

{{-- پخش‌کننده‌ی پلی‌لیست. فقط رابط است؛ صدا را موتور پخش سراسری پخش می‌کند. منطق: resources/js/modules/playlist-player.js --}}
<section
    class="radio card playlist-player pl-player @if ($compact) pl-player--compact @endif"
    aria-label="{{ __('site.playlists.player_title') }}"
    data-playlist-player
    data-tracks="{{ json_encode($tracks, JSON_UNESCAPED_UNICODE) }}"
    data-source-key="playlist:{{ $playlist->id }}"
    data-source-label="{{ $playlist->title }}"
    data-source-url="{{ route('playlists.show', $playlist) }}"
    data-fallback-cover="{{ $playlist->coverUrl() }}"
    data-msg-idle="{{ __('site.playlists.player_idle') }}"
    data-msg-loading="{{ __('site.radio.loading') }}"
    data-msg-error="{{ __('site.radio.error') }}"
    data-msg-instrumental="{{ __('site.song.instrumental') }}"
    data-msg-end="{{ __('site.playlists.player_end') }}"
    data-label-play="{{ __('site.radio.play') }}"
    data-label-pause="{{ __('site.radio.pause') }}"
>
    <div class="radio__cover pl-player__cover" data-pl-cover>
        <img alt="" width="240" height="240" hidden data-pl-image>
        <svg class="radio__cover-icon" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
    </div>

    <div class="pl-player__info" aria-live="polite">
        <p class="radio__label pl-player__label">
            <span class="pl-eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
            {{ __('site.radio.now_playing') }}
        </p>
        <a href="#" class="radio__song" data-pl-title hidden></a>
        <p class="radio__artists" data-pl-artists></p>
        <p class="radio__status" data-pl-status role="status">{{ __('site.playlists.player_idle') }}</p>
    </div>

    <div class="radio__seek pl-player__seek">
        <span class="radio__time" data-pl-current dir="ltr">{{ __('site.radio.unknown_time') }}</span>
        <input type="range" class="radio__range" min="0" max="100" step="1" value="0" disabled aria-label="{{ __('site.radio.seek') }}" data-pl-seek>
        <span class="radio__time" data-pl-duration dir="ltr">{{ __('site.radio.unknown_time') }}</span>
    </div>

    <div class="radio__controls pl-player__controls" dir="ltr">
        <button type="button" class="radio__btn radio__btn--small playlist-player__mode" data-pl-shuffle aria-pressed="false" aria-label="{{ __('site.playlists.shuffle') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 3h5v5"/><path d="M4 20 21 3"/><path d="M21 16v5h-5"/><path d="M15 15l6 6"/><path d="M4 4l5 5"/></svg>
        </button>
        <button type="button" class="radio__btn" data-pl-prev aria-label="{{ __('site.radio.previous') }}">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>
        </button>
        <button type="button" class="radio__btn radio__btn--main" data-pl-toggle aria-label="{{ __('site.radio.play') }}">
            <svg data-icon-play width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
            <svg data-icon-pause width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" hidden><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
        </button>
        <button type="button" class="radio__btn" data-pl-next aria-label="{{ __('site.radio.next') }}">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
        </button>
        <button type="button" class="radio__btn radio__btn--small playlist-player__mode" data-pl-repeat aria-pressed="false" aria-label="{{ __('site.playlists.repeat') }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/></svg>
        </button>
    </div>

</section>
