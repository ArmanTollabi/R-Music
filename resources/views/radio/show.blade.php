<x-layouts.app :title="__('site.radio.title')" :description="__('site.radio.tagline')">
    <div class="container-page page-stack">
        <section
            class="radio card"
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
        >
            <header class="radio__head">
                <span class="radio__badge"><span class="live-dot live-dot--light" aria-hidden="true"></span>{{ __('site.radio.on_air') }}</span>
                <h1 class="radio__title">{{ __('site.radio.title') }}</h1>
                <p class="radio__tagline">{{ __('site.radio.tagline') }}</p>
            </header>

            <div class="radio__stage">
                <div class="radio__cover" data-radio-cover>
                    <img alt="" width="240" height="240" hidden data-radio-image>
                    <svg class="radio__cover-icon" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                </div>

                <div class="radio__info" aria-live="polite">
                    <p class="radio__label">{{ __('site.radio.now_playing') }}</p>
                    <a href="#" class="radio__song" data-radio-title hidden></a>
                    <p class="radio__artists" data-radio-artists></p>
                    <p class="radio__status" data-radio-status role="status">{{ __('site.radio.idle') }}</p>
                </div>
            </div>

            <div class="radio__seek">
                <span class="radio__time" data-radio-current dir="ltr">{{ __('site.radio.unknown_time') }}</span>
                <input type="range" class="radio__range" min="0" max="100" step="1" value="0" disabled aria-label="{{ __('site.radio.seek') }}" data-radio-seek>
                <span class="radio__time" data-radio-duration dir="ltr">{{ __('site.radio.unknown_time') }}</span>
            </div>

            <div class="radio__controls" dir="ltr">
                <button type="button" class="radio__btn radio__btn--small" data-radio-back aria-label="{{ __('site.radio.back10') }}">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M10.5 15.5v-5l-1.5 1" stroke-width="1.6"/></svg>
                </button>
                <button type="button" class="radio__btn" data-radio-prev disabled aria-label="{{ __('site.radio.previous') }}">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>
                </button>
                <button type="button" class="radio__btn radio__btn--main" data-radio-toggle aria-label="{{ __('site.radio.start') }}">
                    <svg data-icon-play width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                    <svg data-icon-pause width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" hidden><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                </button>
                <button type="button" class="radio__btn" data-radio-next aria-label="{{ __('site.radio.next') }}">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
                </button>
                <button type="button" class="radio__btn radio__btn--small" data-radio-forward aria-label="{{ __('site.radio.forward10') }}">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M10.5 15.5v-5l-1.5 1" stroke-width="1.6"/></svg>
                </button>
            </div>
        </section>
    </div>
</x-layouts.app>
