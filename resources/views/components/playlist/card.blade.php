@props(['playlist'])

{{-- کارت عمومی پلی‌لیست؛ همان ظاهر کارت آهنگ/آلبوم تا در کاروسل و شبکه یک‌دست باشد. --}}
<article class="song-card">
    <a href="{{ route('playlists.show', $playlist) }}" class="song-card__link" draggable="false">
        <span class="song-card__cover">
            <x-site.cover :model="$playlist" />
        </span>
        <span class="song-card__title">{{ $playlist->title }}</span>
        <span class="song-card__artists">{{ __('site.playlists.by', ['name' => $playlist->user->name]) }} · {{ __('site.playlists.songs_count', ['count' => \App\Support\Persian::digits($playlist->songs_count ?? 0)]) }}</span>
    </a>
</article>
