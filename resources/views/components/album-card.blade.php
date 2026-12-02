@props(['album'])

{{-- کارت آلبوم: کاور (یا جای‌گزین)، عنوان و خواننده‌ها؛ ظاهر همان کارت آهنگ است. --}}
<article class="song-card">
    <a href="{{ route('albums.show', $album) }}" class="song-card__link" draggable="false">
        <span class="song-card__cover">
            @if ($album->coverUrl())
                <img src="{{ $album->coverUrl() }}" alt="" width="320" height="320" loading="lazy" draggable="false">
            @else
                <svg class="song-card__placeholder" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/></svg>
            @endif
        </span>
        <span class="song-card__title">{{ $album->title }}</span>
        <span class="song-card__artists">{{ $album->artists->isNotEmpty() ? $album->artistNames() : __('site.album.no_artist') }}</span>
    </a>
</article>
