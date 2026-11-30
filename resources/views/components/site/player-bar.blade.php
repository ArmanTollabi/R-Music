{{-- نوار پخش ثابت پایین صفحه. منطق: resources/js/modules/player/player-bar.js (روی موتور پخش). تا آهنگی نباشد hidden است. --}}
<section
    class="pbar"
    aria-label="{{ __('site.player.label') }}"
    data-player-bar
    data-label-play="{{ __('site.radio.play') }}"
    data-label-pause="{{ __('site.radio.pause') }}"
    data-msg-instrumental="{{ __('site.player.instrumental') }}"
    data-label-mute="{{ __('site.player.mute') }}"
    data-label-unmute="{{ __('site.player.unmute') }}"
    data-msg-volume="{{ __('site.player.volume_value', ['percent' => ':percent']) }}"
    data-msg-source="{{ __('site.player.source', ['label' => ':label']) }}"
    hidden
>
    <input type="range" class="pbar__seek radio__range" min="0" max="100" step="1" value="0" disabled aria-label="{{ __('site.radio.seek') }}" data-pbar-seek>

    <div class="container-page pbar__inner">
        <div class="pbar__cover" data-pbar-cover aria-hidden="true">
            <img alt="" width="48" height="48" hidden data-pbar-image>
            <svg class="pbar__cover-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
        </div>

        <div class="pbar__info" aria-live="polite">
            <a href="#" class="pbar__title" data-pbar-title></a>
            <p class="pbar__meta">
                <span class="pbar__artists" data-pbar-artists></span>
                <a href="#" class="pbar__source" data-pbar-source hidden></a>
            </p>
        </div>

        <span class="pbar__time" data-pbar-current dir="ltr">{{ __('site.radio.unknown_time') }}</span>

        <div class="pbar__controls" dir="ltr">
            <button type="button" class="pbar__btn" data-pbar-prev aria-label="{{ __('site.radio.previous') }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>
            </button>
            <button type="button" class="pbar__btn pbar__btn--main" data-pbar-toggle aria-label="{{ __('site.radio.play') }}">
                <svg data-icon-play width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                <svg data-icon-pause width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" hidden><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
            </button>
            <button type="button" class="pbar__btn" data-pbar-next aria-label="{{ __('site.radio.next') }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
            </button>
        </div>

        <span class="pbar__time pbar__time--end" data-pbar-duration dir="ltr">{{ __('site.radio.unknown_time') }}</span>

        <div class="pbar__volume">
            <button type="button" class="pbar__btn pbar__btn--volume" data-pbar-mute aria-label="{{ __('site.player.mute') }}">
                <svg data-vol-icon="off" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M11 5 6 9H3v6h3l5 4z" fill="currentColor" stroke="none"/><path d="m16 9 5 6M21 9l-5 6"/></svg>
                <svg data-vol-icon="low" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M11 5 6 9H3v6h3l5 4z" fill="currentColor" stroke="none"/><path d="M15.5 9.5a4 4 0 0 1 0 5"/></svg>
                <svg data-vol-icon="high" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z" fill="currentColor" stroke="none"/><path d="M15.5 9.5a4 4 0 0 1 0 5M18.5 6.5a8 8 0 0 1 0 11"/></svg>
            </button>
            <input type="range" class="pbar__volume-range" min="0" max="100" step="5" value="100" aria-label="{{ __('site.player.volume') }}" data-pbar-volume>
        </div>

        <button type="button" class="pbar__btn pbar__btn--close" data-pbar-close aria-label="{{ __('site.player.close') }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
</section>
