<footer class="site-footer">
    <div class="container-page site-footer__grid">
        <div class="site-footer__brand">
            <a href="{{ route('home') }}" class="brand" aria-label="{{ __('site.name') }}">
                <span class="brand__mark" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                </span>
                <span dir="ltr">{{ __('site.name') }}</span>
            </a>
            <p class="site-footer__about">{{ __('site.footer.about') }}</p>
            <a href="{{ route('radio') }}" class="btn btn-primary btn-compact site-footer__cta">
                <span class="live-dot live-dot--light" aria-hidden="true"></span>
                {{ __('site.footer.listen_radio') }}
            </a>
        </div>

        <nav class="site-footer__col" aria-label="{{ __('site.footer.quick_links') }}">
            <h2 class="site-footer__title">{{ __('site.footer.quick_links') }}</h2>
            <ul class="site-footer__list">
                <li><a href="{{ route('home') }}">{{ __('site.nav.home') }}</a></li>
                <li><a href="{{ route('songs.index') }}">{{ __('site.nav.songs') }}</a></li>
                <li><a href="{{ route('categories.index') }}">{{ __('site.nav.categories') }}</a></li>
                <li><a href="{{ route('artists.index') }}">{{ __('site.nav.artists') }}</a></li>
                <li><a href="{{ route('albums.index') }}">{{ __('site.nav.albums') }}</a></li>
                <li><a href="{{ route('playlists.index') }}">{{ __('site.nav.playlists') }}</a></li>
                <li><a href="{{ route('radio') }}">{{ __('site.nav.radio') }}</a></li>
            </ul>
        </nav>

        <nav class="site-footer__col" aria-label="{{ __('site.footer.account') }}">
            <h2 class="site-footer__title">{{ __('site.footer.account') }}</h2>
            <ul class="site-footer__list">
                @auth
                    <li><a href="{{ route('dashboard.profile') }}">{{ __('site.account.dashboard') }}</a></li>
                    <li><a href="{{ route('dashboard.likes') }}">{{ __('site.account.likes') }}</a></li>
                    @can('accessAdmin', \App\Models\User::class)
                        <li><a href="{{ route('admin.home') }}">{{ __('admin.panel') }}</a></li>
                    @endcan
                @else
                    <li><a href="{{ route('login') }}" data-auth-open="login">{{ __('auth.login.title') }}</a></li>
                    <li><a href="{{ route('register') }}" data-auth-open="register">{{ __('auth.register.title') }}</a></li>
                @endauth
            </ul>
        </nav>
    </div>

    <div class="site-footer__copy">
        <div class="container-page">
            © {{ \App\Support\Persian::date(now(), 'Y') }} {{ __('site.name') }}. {{ __('site.footer.rights') }}
        </div>
    </div>
</footer>
