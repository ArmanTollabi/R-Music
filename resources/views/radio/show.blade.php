<x-layouts.app :title="__('site.radio.title')" :description="__('site.radio.tagline')">
    <div class="container-page page-stack">
        <section
            class="onair"
            data-radio
            data-url="{{ route('radio.next') }}"
            data-source-label="{{ __('site.radio.title') }}"
            data-source-url="{{ route('radio') }}"
            data-msg-idle="{{ __('site.radio.idle') }}"
            data-msg-loading="{{ __('site.radio.loading') }}"
            data-msg-error="{{ __('site.radio.error') }}"
            data-msg-fetch-error="{{ __('site.radio.fetch_error') }}"
            data-label-play="{{ __('site.radio.play') }}"
            data-label-pause="{{ __('site.radio.pause') }}"
            data-msg-upnext-hint="{{ __('site.radio.up_next_hint') }}"
            data-msg-upnext-loading="{{ __('site.radio.up_next_loading') }}"
            data-like-url="{{ route('songs.like', '__ID__') }}"
            data-unlike-url="{{ route('songs.unlike', '__ID__') }}"
            data-label-like="{{ __('site.radio.like') }}"
            data-label-unlike="{{ __('site.radio.unlike') }}"
            data-msg-like-error="{{ __('site.like.error') }}"
            @guest data-login-url="{{ route('login') }}" @endguest
        >
            <div class="onair__backdrop" aria-hidden="true"></div>

            <header class="onair__head">
                <span class="onair__badge"><span class="live-dot live-dot--light" aria-hidden="true"></span>{{ __('site.radio.on_air') }}</span>
                <h1 class="onair__title">{{ __('site.radio.title') }}</h1>
                <p class="onair__tagline">{{ __('site.radio.tagline') }}</p>
                <p class="onair__count">{{ __('site.radio.song_count', ['count' => $songCount]) }}</p>
            </header>

            <div class="onair__dial" aria-hidden="true">
                <ul class="onair__dial-scale">
                    @foreach (__('site.radio.dial') as $mark)
                        <li>{{ $mark }}</li>
                    @endforeach
                </ul>
                <div class="onair__dial-ticks"><span class="onair__needle"></span></div>
            </div>

            <div class="onair__stage">
                <div class="onair__art">
                    <span class="onair__vinyl" aria-hidden="true"></span>
                    <div class="onair__cover" data-radio-cover>
                        <img alt="" width="320" height="320" hidden data-radio-image>
                        <svg class="onair__cover-icon" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                    </div>
                </div>

                <div class="onair__panel">
                    <div class="onair__info" aria-live="polite">
                        <p class="onair__label">{{ __('site.radio.now_playing') }}</p>
                        <a href="#" class="onair__song" data-radio-title hidden></a>
                        <p class="onair__artists" data-radio-artists></p>
                        <p class="onair__status" data-radio-status role="status">{{ __('site.radio.idle') }}</p>
                    </div>

                    <button type="button" class="onair__like" data-radio-like aria-pressed="false" aria-label="{{ __('site.radio.like') }}" hidden>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-radio-like-icon><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                        <span data-radio-like-label>{{ __('site.radio.like') }}</span>
                    </button>

                    <div class="onair__eq" aria-hidden="true" data-radio-eq>
                        @foreach (range(1, 32) as $bar)
                            <span></span>
                        @endforeach
                    </div>

                    <div class="onair__seek">
                        <span class="onair__time" data-radio-current dir="ltr">{{ __('site.radio.unknown_time') }}</span>
                        <input type="range" class="onair__range" min="0" max="100" step="1" value="0" disabled aria-label="{{ __('site.radio.seek') }}" data-radio-seek>
                        <span class="onair__time" data-radio-duration dir="ltr">{{ __('site.radio.unknown_time') }}</span>
                    </div>

                    <div class="onair__controls" dir="ltr">
                        <button type="button" class="onair__btn onair__btn--small" data-radio-back aria-label="{{ __('site.radio.back10') }}">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M10.5 15.5v-5l-1.5 1" stroke-width="1.6"/></svg>
                        </button>
                        <button type="button" class="onair__btn" data-radio-prev disabled aria-label="{{ __('site.radio.previous') }}">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>
                        </button>
                        <button type="button" class="onair__btn onair__btn--main" data-radio-toggle aria-label="{{ __('site.radio.start') }}">
                            <svg data-icon-play width="34" height="34" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                            <svg data-icon-pause width="34" height="34" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" hidden><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                        </button>
                        <button type="button" class="onair__btn" data-radio-next aria-label="{{ __('site.radio.next') }}">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
                        </button>
                        <button type="button" class="onair__btn onair__btn--small" data-radio-forward aria-label="{{ __('site.radio.forward10') }}">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M10.5 15.5v-5l-1.5 1" stroke-width="1.6"/></svg>
                        </button>
                    </div>

                    <dl class="onair__keys" aria-label="{{ __('site.radio.shortcuts') }}">
                        <div><dt><kbd>Space</kbd></dt><dd>{{ __('site.radio.shortcut_play') }}</dd></div>
                        <div><dt><kbd>←</kbd><kbd>→</kbd></dt><dd>{{ __('site.radio.shortcut_seek') }}</dd></div>
                        <div><dt><kbd>N</kbd></dt><dd>{{ __('site.radio.shortcut_next') }}</dd></div>
                        <div><dt><kbd>L</kbd></dt><dd>{{ __('site.radio.shortcut_like') }}</dd></div>
                    </dl>
                </div>
            </div>

            <div class="onair__lists">
                <div class="onair__block">
                    <h2 class="onair__heading">{{ __('site.radio.up_next') }}</h2>
                    <button type="button" class="onair__next" data-radio-upnext aria-label="{{ __('site.radio.play_up_next') }}" disabled>
                        <span class="onair__mini" data-radio-upnext-cover>
                            <img alt="" width="96" height="96" loading="lazy" hidden data-radio-upnext-image>
                        </span>
                        <span class="onair__next-text">
                            <strong data-radio-upnext-title>{{ __('site.radio.up_next_hint') }}</strong>
                            <small data-radio-upnext-artists></small>
                        </span>
                        <svg class="onair__next-icon" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
                    </button>
                </div>

                <div class="onair__block">
                    <h2 class="onair__heading">{{ __('site.radio.recent') }}</h2>
                    <ol class="onair__recent" data-radio-recent></ol>
                    <p class="onair__empty" data-radio-recent-empty>{{ __('site.radio.recent_empty') }}</p>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
