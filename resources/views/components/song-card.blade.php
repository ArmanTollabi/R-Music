@props(['song'])

{{-- کارت آهنگ: کاور (یا جای‌گزین)، عنوان، و نام خواننده فقط اگر وجود داشته باشد. --}}
<article class="song-card">
    <a href="{{ route('songs.show', $song) }}" class="song-card__link" draggable="false">
        <span class="song-card__cover">
            <x-site.cover :model="$song" />
        </span>
        <span class="song-card__title">{{ $song->title }}</span>
        @if ($song->artists->isNotEmpty())
            <span class="song-card__artists">{{ $song->artistNames() }}</span>
        @else
            <span class="song-card__artists">{{ __('site.song.instrumental') }}</span>
        @endif
    </a>
</article>
