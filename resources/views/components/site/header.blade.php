{{--
    هدر سایت. منطق منوها در resources/js/modules/nav.js و جستجو در search.js است.
    موبایل: دکمه‌ی منو، پنل بازشونده. دسکتاپ: همه‌چیز در یک ردیف.
--}}
<header class="site-header">
    <div class="container-page site-header__inner">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ __('site.name') }}">
            <span class="brand__mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
            </span>
            <span dir="ltr">{{ __('site.name') }}</span>
        </a>

        <button
            type="button"
            class="site-header__toggle"
            data-nav-toggle
            aria-expanded="false"
            aria-controls="site-panel"
            aria-label="{{ __('site.nav.menu') }}"
        >
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>

        <div class="site-header__panel" id="site-panel" data-nav-panel>
            <form
                class="site-search"
                role="search"
                data-search
                data-url="{{ route('search') }}"
                data-min="{{ \App\Http\Controllers\SearchController::MIN_LENGTH }}"
                data-msg-loading="{{ __('site.search.loading') }}"
                data-msg-empty="{{ __('site.search.empty') }}"
                data-msg-error="{{ __('site.search.error') }}"
                method="GET"
                action="{{ route('search.results') }}"
            >
                <label for="site-search-input" class="sr-only">{{ __('site.search.label') }}</label>
                <svg class="site-search__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input
                    id="site-search-input"
                    name="q"
                    type="search"
                    class="field site-search__input"
                    placeholder="{{ __('site.search.placeholder') }}"
                    autocomplete="off"
                    enterkeyhint="search"
                    aria-controls="site-search-results"
                    aria-expanded="false"
                    data-search-input
                >
                <span class="site-search__spinner" aria-hidden="true"></span>
                <span class="site-search__bar" aria-hidden="true"></span>
                <div class="site-search__results" id="site-search-results" data-search-results hidden>
                    <p class="site-search__status" role="status" aria-live="polite" data-search-status></p>
                    <ul class="site-search__list" data-search-list></ul>
                    <a href="{{ route('search.results') }}" class="site-search__all" data-search-all data-base-url="{{ route('search.results') }}" data-label="{{ __('site.search.view_all') }}" hidden></a>
                </div>

                <template data-search-template>
                    <li>
                        <a href="#" class="site-search__item" data-search-link>
                            <span class="site-search__thumb" aria-hidden="true"><img alt="" width="44" height="44" loading="lazy" hidden data-search-cover></span>
                            <span class="site-search__text">
                                <span class="site-search__title" data-search-title></span>
                                <span class="site-search__artists" data-search-artists></span>
                            </span>
                        </a>
                    </li>
                </template>
            </form>

            <nav class="site-nav" aria-label="{{ __('site.nav.label') }}">
                <a href="{{ route('home') }}" class="site-nav__link" @if (request()->routeIs('home')) aria-current="page" @endif>
                    {{ __('site.nav.home') }}
                </a>

                <a href="{{ route('songs.index') }}" class="site-nav__link" @if (request()->routeIs('songs.index')) aria-current="page" @endif>
                    {{ __('site.nav.songs') }}
                </a>

                {{-- دسته‌بندی‌ها --}}
                <div class="nav-dropdown" data-dropdown>
                    <button type="button" class="site-nav__link nav-dropdown__button" aria-expanded="false" @if ($inCategories) aria-current="true" @endif data-dropdown-button>
                        {{ __('site.nav.categories') }}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>

                    <div class="nav-dropdown__menu" data-dropdown-menu>
                        <ul class="nav-list">
                            @forelse ($categories as $category)
                                <li @class(['nav-list__item', 'is-open' => $isExpanded($category)]) data-subgroup>
                                    <div class="nav-list__row">
                                        <a
                                            href="{{ route('categories.show', $category) }}"
                                            class="nav-list__link"
                                            @if ($category->getKey() === $activeCategoryId) aria-current="page" @elseif ($category->getKey() === $activeRootId) aria-current="true" @endif
                                        >{{ $category->name }}</a>
                                        @if ($category->children->isNotEmpty())
                                            <button
                                                type="button"
                                                class="nav-list__toggle"
                                                aria-expanded="{{ $isExpanded($category) ? 'true' : 'false' }}"
                                                aria-label="{{ __('site.nav.subcategories_of', ['name' => $category->name]) }}"
                                                data-subgroup-button
                                            >
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                        @endif
                                    </div>

                                    @if ($category->children->isNotEmpty())
                                        <ul class="nav-list nav-list--nested" data-subgroup-menu @unless ($isExpanded($category)) hidden @endunless>
                                            @foreach ($category->children as $child)
                                                <li><a href="{{ route('categories.show', $child) }}" class="nav-list__link" @if ($child->getKey() === $activeCategoryId) aria-current="page" @endif>{{ $child->name }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @empty
                                <li class="nav-list__empty">{{ __('site.nav.no_categories') }}</li>
                            @endforelse
                        </ul>

                        <a href="{{ route('categories.index') }}" class="nav-dropdown__all" @if (request()->routeIs('categories.index')) aria-current="page" @endif>{{ __('site.nav.all_categories') }}</a>
                    </div>
                </div>

                {{-- خواننده‌ها --}}
                <div class="nav-dropdown" data-dropdown>
                    <button type="button" class="site-nav__link nav-dropdown__button" aria-expanded="false" @if ($inArtists) aria-current="true" @endif data-dropdown-button>
                        {{ __('site.nav.artists') }}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>

                    <div class="nav-dropdown__menu" data-dropdown-menu>
                        <ul class="nav-list">
                            @forelse ($artists as $artist)
                                <li><a href="{{ route('artists.show', $artist) }}" class="nav-list__link" @if ($artist->getKey() === $activeArtistId) aria-current="page" @endif>{{ $artist->name }}</a></li>
                            @empty
                                <li class="nav-list__empty">{{ __('site.nav.no_artists') }}</li>
                            @endforelse
                        </ul>

                        <a href="{{ route('artists.index') }}" class="nav-dropdown__all" @if (request()->routeIs('artists.index')) aria-current="page" @endif>{{ __('site.nav.all_artists') }}</a>
                    </div>
                </div>

                <a href="{{ route('albums.index') }}" class="site-nav__link" @if (request()->routeIs('albums.*')) aria-current="page" @endif>
                    {{ __('site.nav.albums') }}
                </a>

                <a href="{{ route('playlists.index') }}" class="site-nav__link" @if (request()->routeIs('playlists.*')) aria-current="page" @endif>
                    {{ __('site.nav.playlists') }}
                </a>

                <a href="{{ route('radio') }}" class="site-nav__link site-nav__radio" @if (request()->routeIs('radio')) aria-current="page" @endif>
                    <span class="live-dot" aria-hidden="true"></span>
                    {{ __('site.nav.radio') }}
                </a>
            </nav>
        </div>

        <div class="site-header__actions">
            @auth
                <div class="nav-dropdown nav-dropdown--user" data-dropdown>
                    <button type="button" class="site-nav__link nav-dropdown__button user-menu__button" aria-expanded="false" aria-haspopup="true" data-dropdown-button>
                        <x-account.mini-avatar :user="auth()->user()" :sync="true" />
                        <span class="user-menu__name">{{ auth()->user()->name }}</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>

                    <div class="nav-dropdown__menu nav-dropdown__menu--end" data-dropdown-menu>
                        <ul class="nav-list">
                            @can('accessAdmin', \App\Models\User::class)
                                <li><a href="{{ route('admin.home') }}" class="nav-list__link">{{ __('admin.panel') }}</a></li>
                            @endcan
                            <li><a href="{{ route('dashboard.profile') }}" class="nav-list__link">{{ __('site.account.dashboard') }}</a></li>
                            <li><a href="{{ route('dashboard.likes') }}" class="nav-list__link">{{ __('site.account.likes') }}</a></li>
                            <li><a href="{{ route('dashboard.playlists.index') }}" class="nav-list__link">{{ __('site.account.playlists') }}</a></li>
                            <li class="nav-list__sep">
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
                                    <button type="submit" class="nav-list__link nav-list__button">{{ __('auth.logout') }}</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            @else
                {{-- موبایل: یک دکمه. دسکتاپ: دو دکمه. --}}
                <a href="{{ route('login') }}" class="btn btn-primary btn-compact auth-combined" data-auth-open="login">{{ __('site.nav.login_register') }}</a>
                <a href="{{ route('login') }}" class="btn btn-secondary btn-compact auth-split" data-auth-open="login">{{ __('auth.login.title') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-compact auth-split" data-auth-open="register">{{ __('auth.register.title') }}</a>
            @endauth
        </div>
    </div>
</header>
