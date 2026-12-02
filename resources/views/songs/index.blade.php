@use('App\Support\Persian')
<x-layouts.app
    :title="__('site.song.index_title')"
    :description="__('site.song.index_lead')"
    :robots="$sort === 'latest' ? 'index,follow' : 'noindex,follow'"
>
    <div class="container-page page-stack">
        <header class="page-head page-head--split">
            <div class="page-head__text">
                <h1 class="page-title">{{ __('site.song.index_title') }}</h1>
                <p class="page-lead">{{ __('site.song.index_lead') }}</p>
            </div>
            @if ($songs->total() > 0)
                <span class="page-count">{{ __('site.song.index_count', ['count' => Persian::digits($songs->total())]) }}</span>
            @endif
        </header>

        @if ($songs->isEmpty())
            <p class="empty-note">{{ __('site.song.index_empty') }}</p>
        @else
            <nav class="sort-tabs" aria-label="{{ __('site.song.sort_label') }}">
                @foreach ($sorts as $key)
                    <a
                        href="{{ $key === 'latest' ? route('songs.index') : route('songs.index', ['sort' => $key]) }}"
                        class="sort-tabs__link"
                        @if ($key === $sort) aria-current="page" @endif
                    >{{ __('site.song.sort.'.$key) }}</a>
                @endforeach
            </nav>

            <ul class="grid-list grid-list--songs" role="list">
                @foreach ($songs as $song)
                    <li><x-song-card :song="$song" /></li>
                @endforeach
            </ul>

            {{ $songs->links('pagination.site') }}
        @endif
    </div>
</x-layouts.app>
