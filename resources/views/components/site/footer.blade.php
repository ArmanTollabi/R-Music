<footer class="site-footer">
    <div class="container-page site-footer__inner">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ __('site.name') }}">
            <span class="brand__mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
            </span>
            <span dir="ltr">{{ __('site.name') }}</span>
        </a>
        <p class="site-footer__about">{{ __('site.footer.about') }}</p>
    </div>
    <div class="site-footer__copy">
        © {{ \App\Support\Persian::date(now(), 'Y') }} {{ __('site.name') }}. {{ __('site.footer.rights') }}
    </div>
</footer>
