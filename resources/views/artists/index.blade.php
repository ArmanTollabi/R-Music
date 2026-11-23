<x-layouts.app :title="__('site.artist.all')" :description="__('site.artist.all')">
    <div class="container-page page-stack">
        <h1 class="page-title">{{ __('site.artist.all') }}</h1>

        @if ($artists->isEmpty())
            <p class="empty-note">{{ __('site.nav.no_artists') }}</p>
        @else
            <ul class="grid-list" role="list">
                @foreach ($artists as $artist)
                    <li>
                        <a href="{{ route('artists.show', $artist) }}" class="artist-tile">
                            <span class="artist-tile__photo">
                                @if ($artist->photoUrl())
                                    <img src="{{ $artist->photoUrl() }}" alt="" width="96" height="96" loading="lazy">
                                @endif
                            </span>
                            <span class="artist-tile__name">{{ $artist->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            {{ $artists->links('pagination.site') }}
        @endif
    </div>
</x-layouts.app>
