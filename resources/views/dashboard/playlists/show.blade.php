<x-layouts.dashboard :title="$playlist->title">
    <section class="card dash-card" aria-labelledby="dash-playlist" data-playlists-root data-page="show" data-msg-error="{{ __('site.playlists.error') }}" data-msg-deleted="{{ __('site.playlists.deleted') }}">
        <a href="{{ route('dashboard.playlists.index') }}" class="back-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            {{ __('site.playlists.back') }}
        </a>

        <div class="playlist-dash-top">
        <header class="playlist-head" data-playlist-head="{{ $playlist->id }}">
            <x-playlist.cover :playlist="$playlist" size="lg" />

            <div class="playlist-head__body">
                <h1 id="dash-playlist" class="page-title" data-playlist-title>{{ $playlist->title }}</h1>
                <p class="playlist-head__desc" data-playlist-description @if (! $playlist->description) hidden @endif>{{ $playlist->description }}</p>
                <p class="playlist-card__meta">
                    <span class="badge-pill badge-pill--{{ $playlist->visibility->value }}" data-playlist-visibility>{{ $playlist->visibility->label() }}</span>
                    <span data-playlist-songs-count>{{ __('site.playlists.songs_count', ['count' => \App\Support\Persian::digits($playlist->songs_count)]) }}</span>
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
        </header>

        @if (count($tracks) > 0)
            <x-playlist.player :tracks="$tracks" :playlist="$playlist" compact />
        @endif
        </div>

        <div>
            <h2 class="section__title">{{ __('site.playlists.songs_title') }}</h2>

            <p class="empty-note" data-playlist-songs-empty @if ($songs->isNotEmpty()) hidden @endif>{{ __('site.playlists.songs_empty') }}</p>

            <ul class="grid-list grid-list--songs" role="list" data-playlist-songs>
                @foreach ($songs as $song)
                    <li class="liked-item" data-playlist-song="{{ $song->id }}">
                        <x-song-card :song="$song" />
                        <form
                            method="POST"
                            action="{{ route('dashboard.playlists.songs.destroy', [$playlist, $song]) }}"
                            class="inline-form"
                            data-playlist-song-remove
                            data-confirm
                            data-confirm-variant="danger"
                            data-confirm-title="{{ __('site.playlists.remove_song_title') }}"
                            data-confirm-message="{{ __('site.playlists.remove_song_message', ['title' => $song->title, 'playlist' => $playlist->title]) }}"
                            data-confirm-button="{{ __('site.playlists.remove_song_button') }}"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-secondary btn-compact liked-item__remove">{{ __('site.playlists.remove_song') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>

        <p class="like-status" role="status" aria-live="polite" data-playlists-status></p>
    </section>

    <x-playlist.form-modal />
</x-layouts.dashboard>
