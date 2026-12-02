@props(['label'])

{{-- کاروسل افقی: با موس کشیده می‌شود، با لمس اسکرول طبیعی، با کلیدهای قبلی/بعدی. منطق در carousel.js --}}
<div class="carousel" data-carousel>
    <button type="button" class="carousel__btn carousel__btn--prev" data-carousel-prev aria-label="{{ __('site.song.previous') }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
    </button>

    <ul class="carousel__track" data-carousel-track role="list" tabindex="0" aria-label="{{ $label }}">
        {{ $slot }}
    </ul>

    <button type="button" class="carousel__btn carousel__btn--next" data-carousel-next aria-label="{{ __('site.song.next') }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
    </button>
</div>
