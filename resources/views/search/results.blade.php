<x-layouts.app :title="__('site.search.page_title')" robots="noindex,follow">
    <div class="container-page page-stack">
        <header class="page-head">
            <h1 class="page-title">{{ __('site.search.page_title') }}</h1>
            @if ($valid)
                <p class="page-lead">{{ __('site.search.page_lead', ['term' => $term, 'count' => \App\Support\Persian::digits($songs->total())]) }}</p>
            @endif
        </header>

        @if (! $valid)
            <p class="empty-note">{{ __('site.search.too_short', ['min' => \App\Support\Persian::digits(\App\Http\Controllers\SearchController::MIN_LENGTH)]) }}</p>
        @elseif ($songs->isEmpty())
            <p class="empty-note">{{ __('site.search.empty') }}</p>
        @else
            <ul class="grid-list grid-list--songs" role="list">
                @foreach ($songs as $song)
                    <li><x-song-card :song="$song" /></li>
                @endforeach
            </ul>
            {{ $songs->links('pagination.site') }}
        @endif
    </div>
</x-layouts.app>
