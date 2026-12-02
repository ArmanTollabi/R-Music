@props(['song'])

{{-- کارت آهنگ: کاور (یا جای‌گزین)، عنوان، و نام خواننده فقط اگر وجود داشته باشد. --}}
<article class="song-card">
    <a href="{{ route('songs.show', $song) }}" class="song-card__link" draggable="false">
        <span class="song-card__cover">
            @if ($song->coverUrl())
                <img src="{{ $song->coverUrl() }}" alt="" width="320" height="320" loading="lazy" draggable="false">
            @else
                <svg class="song-card__placeholder" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
            @endif
        </span>
        <span class="song-card__title">{{ $song->title }}</span>
        @if ($song->artists->isNotEmpty())
            <span class="song-card__artists">{{ $song->artistNames() }}</span>
        @else
            <span class="song-card__artists">{{ __('site.song.instrumental') }}</span>
        @endif
    </a>
</article>
