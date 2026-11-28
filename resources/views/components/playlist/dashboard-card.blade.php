@props(['playlist'])

{{-- کارت پلی‌لیست در داشبورد. ویرایش مودال را باز می‌کند (playlist-form.js) و حذف ایجکسی با مودال تأیید است (dashboard-playlists.js). --}}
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

        <div class="playlist-card__actions">
            <button
                type="button"
                class="btn btn-secondary btn-compact"
                data-playlist-open
                data-mode="edit"
                data-update-url="{{ route('dashboard.playlists.update', $playlist) }}"
                data-title="{{ $playlist->title }}"
                data-description="{{ $playlist->description }}"
                data-visibility="{{ $playlist->visibility->value }}"
                data-cover-url="{{ $playlist->coverUrl() }}"
            >{{ __('site.playlists.edit') }}</button>

            <form
                method="POST"
                action="{{ route('dashboard.playlists.destroy', $playlist) }}"
                class="inline-form"
                data-playlist-delete-form
                data-confirm
                data-confirm-variant="danger"
                data-confirm-title="{{ __('site.playlists.delete_title', ['title' => $playlist->title]) }}"
                data-confirm-message="{{ __('site.playlists.delete_message') }}"
                data-confirm-button="{{ __('site.playlists.delete_button') }}"
            >
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-compact">{{ __('site.playlists.delete') }}</button>
            </form>
        </div>
    </div>
</li>
