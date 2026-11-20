<header class="site-header">
    <div class="container-page site-header__inner">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ __('site.name') }}">
            <span class="brand__mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
            </span>
            <span dir="ltr">{{ __('site.name') }}</span>
        </a>

        <nav class="site-nav" aria-label="{{ __('site.nav.label') }}">
            <a href="{{ route('home') }}" class="site-nav__link" @if (request()->routeIs('home')) aria-current="page" @endif>
                {{ __('site.nav.home') }}
            </a>
        </nav>

        <div class="site-header__actions">
            @auth
                @can('accessAdmin', \App\Models\User::class)
                    <a href="{{ route('admin.home') }}" class="btn btn-secondary btn-compact">{{ __('admin.panel') }}</a>
                @endcan
                <span class="site-header__user">{{ auth()->user()->name }}</span>
                <form
                    method="POST"
                    action="{{ route('logout') }}"
                    class="inline-form"
                    data-confirm
                    data-confirm-title="{{ __('ui.logout.title') }}"
                    data-confirm-message="{{ __('ui.logout.message') }}"
                    data-confirm-button="{{ __('auth.logout') }}"
                >
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-compact">{{ __('auth.logout') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-secondary btn-compact">{{ __('auth.login.title') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-compact">{{ __('auth.register.title') }}</a>
            @endauth
        </div>
    </div>
</header>
