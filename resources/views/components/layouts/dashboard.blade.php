@props(['title' => null])

<x-layouts.app :title="$title" robots="noindex,nofollow" :pjax="false">
    <div class="container-page dashboard">
        <aside class="dashboard__side">
            <div class="dashboard__user">
                <x-account.mini-avatar :user="auth()->user()" size="lg" :sync="true" />
                <div class="dashboard__who">
                    <p class="dashboard__name">{{ auth()->user()->name }}</p>
                    <p class="dashboard__email" dir="ltr">{{ auth()->user()->email }}</p>
                </div>
            </div>

            <nav class="dashboard__nav" aria-label="{{ __('site.account.nav') }}">
                <a href="{{ route('dashboard.profile') }}" class="dashboard__link" @if (request()->routeIs('dashboard.profile*')) aria-current="page" @endif>
                    {{ __('site.account.profile') }}
                </a>
                <a href="{{ route('dashboard.likes') }}" class="dashboard__link" @if (request()->routeIs('dashboard.likes')) aria-current="page" @endif>
                    {{ __('site.account.likes') }}
                </a>
                <a href="{{ route('dashboard.playlists.index') }}" class="dashboard__link" @if (request()->routeIs('dashboard.playlists.*')) aria-current="page" @endif>
                    {{ __('site.account.playlists') }}
                </a>
            </nav>
        </aside>

        <div class="dashboard__main">
            {{ $slot }}
        </div>
    </div>

    <x-image-crop-modal />
</x-layouts.app>
