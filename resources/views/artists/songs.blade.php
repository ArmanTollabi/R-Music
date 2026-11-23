<x-layouts.app :title="__('site.artist.all_songs_title', ['name' => $artist->name])" :description="__('site.artist.all_songs_title', ['name' => $artist->name])">
    <div class="container-page page-stack">
        <header class="page-head">
            <h1 class="page-title">{{ __('site.artist.all_songs_title', ['name' => $artist->name]) }}</h1>
            <p class="page-lead">
                {{ __('site.artist.all_songs_lead', ['count' => \App\Support\Persian::digits($songs->total())]) }}
                ·
                <a href="{{ route('artists.show', $artist) }}">{{ __('site.artist.back_to_profile', ['name' => $artist->name]) }}</a>
            </p>
        </header>

        @if ($songs->isEmpty())
            <p class="empty-note">{{ __('site.artist.no_works') }}</p>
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
