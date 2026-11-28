@props(['playlist'])

{{-- کارت پلی‌لیست در داشبورد. ویرایش و حذف فقط داخل صفحه‌ی خود پلی‌لیست است. --}}
<li class="playlist-card" data-playlist-card="{{ $playlist->id }}">
    <a href="{{ route('dashboard.playlists.show', $playlist) }}" class="playlist-card__link" aria-label="{{ $playlist->title }}">
        <x-playlist.cover :playlist="$playlist" size="card" />
    </a>

    <div class="playlist-card__body">
        <h3 class="playlist-card__title"><a href="{{ route('dashboard.playlists.show', $playlist) }}" data-playlist-title>{{ $playlist->title }}</a></h3>

        <p class="playlist-card__meta">
            <span class="badge-pill badge-pill--{{ $playlist->visibility->value }}" data-playlist-visibility>{{ $playlist->visibility->label() }}</span>
            <span data-playlist-songs-count>{{ __('site.playlists.songs_count', ['count' => \App\Support\Persian::digits($playlist->songs_count ?? 0)]) }}</span>
        </p>
    </div>
</li>
