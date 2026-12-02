@props(['playlist', 'song'])

{{-- یک ردیف پلی‌لیست در مودال «افزودن به پلی‌لیست». کلیک: افزودن یا برداشتن همین آهنگ (playlist-picker.js). --}}
<li class="picker-item">
    <button
        type="button"
        class="picker-item__btn"
        data-picker-item
        data-add-url="{{ route('dashboard.playlists.songs.store', [$playlist, $song]) }}"
        data-remove-url="{{ route('dashboard.playlists.songs.destroy', [$playlist, $song]) }}"
        aria-pressed="{{ $playlist->has_song ? 'true' : 'false' }}"
    >
        <x-playlist.cover :playlist="$playlist" size="thumb" />
        <span class="picker-item__text">
            <strong class="picker-item__title">{{ $playlist->title }}</strong>
            <small>{{ $playlist->visibility->label() }} · <span data-picker-count>{{ __('site.playlists.songs_count', ['count' => \App\Support\Persian::digits($playlist->songs_count)]) }}</span></small>
        </span>
        <span class="picker-item__mark" aria-hidden="true">
            <svg class="picker-item__plus" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            <svg class="picker-item__tick" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>
        </span>
    </button>
</li>
