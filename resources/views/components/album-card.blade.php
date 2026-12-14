@props(['album'])

{{-- کارت آلبوم: کاور (یا جای‌گزین)، عنوان و خواننده‌ها؛ ظاهر همان کارت آهنگ است. --}}
<article class="song-card">
    <a href="{{ route('albums.show', $album) }}" class="song-card__link" draggable="false">
        <span class="song-card__cover">
            <x-site.cover :model="$album" />
        </span>
        <span class="song-card__title">{{ $album->title }}</span>
        <span class="song-card__artists">{{ $album->artists->isNotEmpty() ? $album->artistNames() : __('site.album.no_artist') }}</span>
    </a>
</article>
