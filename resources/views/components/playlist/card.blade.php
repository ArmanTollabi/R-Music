@props(['playlist'])

{{-- کارت عمومی پلی‌لیست؛ همان ظاهر کارت آهنگ/آلبوم تا در کاروسل و شبکه یک‌دست باشد. --}}
<article class="song-card">
    <a href="{{ route('playlists.show', $playlist) }}" class="song-card__link" draggable="false">
        <span class="song-card__cover">
            @if ($playlist->coverUrl())
                <img src="{{ $playlist->coverUrl() }}" alt="" width="320" height="320" loading="lazy" draggable="false">
            @else
                <svg class="song-card__placeholder" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h13"/><path d="M3 12h13"/><path d="M3 18h7"/><path d="M19 15V4l3 1"/><circle cx="17" cy="16" r="3"/></svg>
            @endif
        </span>
        <span class="song-card__title">{{ $playlist->title }}</span>
        <span class="song-card__artists">{{ __('site.playlists.by', ['name' => $playlist->user->name]) }} · {{ __('site.playlists.songs_count', ['count' => \App\Support\Persian::digits($playlist->songs_count ?? 0)]) }}</span>
    </a>
</article>
