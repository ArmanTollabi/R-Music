@props(['playlist', 'size' => 'md'])

{{-- کاور پلی‌لیست؛ بدون کاور یک جایگزین گرادیانی با آیکون فهرست نمایش می‌دهد. --}}
<div {{ $attributes->class(['playlist-cover', 'playlist-cover--'.$size]) }} data-playlist-cover>
    @if ($playlist->coverUrl())
        <img src="{{ $playlist->coverUrl() }}" alt="" width="320" height="320" loading="lazy" data-playlist-cover-img>
    @else
        <span class="playlist-cover__empty" aria-hidden="true" data-playlist-cover-empty>
            <svg width="40%" height="40%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h13"/><path d="M3 12h13"/><path d="M3 18h7"/><path d="M19 15V4l3 1"/><circle cx="17" cy="16" r="3"/></svg>
        </span>
    @endif
</div>
