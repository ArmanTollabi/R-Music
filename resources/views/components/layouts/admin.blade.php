@props(['title' => null])

<x-layouts.app :title="$title" robots="noindex,nofollow" :chrome="false">
    <div class="admin">
        <aside class="admin__sidebar">
            <div class="admin__bar">
                <a href="{{ route('admin.home') }}" class="brand admin__brand" aria-label="{{ __('admin.panel') }}">
                    <span class="brand__mark" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                    </span>
                    <span>{{ __('admin.panel') }}</span>
                </a>

                <button type="button" class="admin__toggle" data-admin-toggle aria-expanded="false" aria-controls="admin-menu" aria-label="{{ __('admin.nav.toggle') }}">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>

            <div class="admin__menu" id="admin-menu" data-admin-menu>

                <nav class="admin__nav" aria-label="{{ __('admin.nav.label') }}">
                    @can('viewStats', \App\Models\User::class)
                        <a href="{{ route('admin.stats') }}" class="admin__link" @if (request()->routeIs('admin.stats')) aria-current="page" @endif>
                            {{ __('admin.nav.stats') }}
                        </a>
                    @endcan
                    <a href="{{ route('admin.songs.index') }}" class="admin__link" @if (request()->routeIs('admin.songs.*')) aria-current="page" @endif>
                        {{ __('admin.nav.songs') }}
                    </a>
                    <a href="{{ route('admin.albums.index') }}" class="admin__link" @if (request()->routeIs('admin.albums.*')) aria-current="page" @endif>
                        {{ __('admin.nav.albums') }}
                    </a>
                    <a href="{{ route('admin.comments.index') }}" class="admin__link" @if (request()->routeIs('admin.comments.*')) aria-current="page" @endif>
                        {{ __('admin.nav.comments') }}
                        <x-admin.pending-comments />
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="admin__link" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                        {{ __('admin.nav.users') }}
                    </a>
                    <a href="{{ route('admin.categories.index') }}" class="admin__link" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                        {{ __('admin.nav.categories') }}
                    </a>
                    <a href="{{ route('admin.artists.index') }}" class="admin__link" @if (request()->routeIs('admin.artists.*')) aria-current="page" @endif>
                        {{ __('admin.nav.artists') }}
                    </a>
                    @can('manageSettings', \App\Models\User::class)
                        <a href="{{ route('admin.settings.edit') }}" class="admin__link" @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                            {{ __('admin.nav.settings') }}
                        </a>
                    @endcan
                </nav>

                <div class="admin__account">
                    <span class="admin__user">{{ auth()->user()->name }}</span>
                    <a href="{{ route('home') }}" class="btn btn-secondary btn-compact">{{ __('admin.nav.back_to_site') }}</a>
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
                </div>
            </div>
        </aside>

        <div class="admin__main">
            {{ $slot }}
        </div>
    </div>

    <x-image-crop-modal />
</x-layouts.app>
