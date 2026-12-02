<x-layouts.app :title="__('site.playlists.public_title')" :description="__('site.playlists.public_lead')">
    <div class="container-page page-stack">
        <header class="page-head">
            <h1 class="page-title">{{ __('site.playlists.public_title') }}</h1>
            <p class="page-lead">{{ __('site.playlists.public_lead') }}</p>
        </header>

        <nav class="sort-tabs" aria-label="{{ __('site.playlists.sort_label') }}">
            @foreach ($sorts as $name)
                <a
                    href="{{ route('playlists.index', $name === 'newest' ? [] : ['sort' => $name]) }}"
                    class="sort-tabs__link"
                    @if ($sort === $name) aria-current="page" @endif
                >{{ __('site.playlists.sort_'.$name) }}</a>
            @endforeach
        </nav>

        @if ($playlists->isEmpty())
            <p class="empty-note">{{ __('site.playlists.public_empty') }}</p>
        @else
            <ul class="grid-list grid-list--songs" role="list">
                @foreach ($playlists as $playlist)
                    <li><x-playlist.card :playlist="$playlist" /></li>
                @endforeach
            </ul>
            {{ $playlists->links('pagination.site') }}
        @endif
    </div>
</x-layouts.app>
