@use('App\Support\Persian')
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

        <section class="pl-tracks pl-tracks--manage" aria-labelledby="dash-tracks">
            <header class="pl-tracks__head">
                <h2 id="dash-tracks" class="section__title">{{ __('site.playlists.songs_title') }}</h2>
                <span class="pl-tracks__count" data-playlist-songs-count>{{ __('site.playlists.songs_count_chip', ['count' => Persian::digits($songs->count())]) }}</span>
            </header>

            <p class="empty-note" data-playlist-songs-empty @if ($songs->isNotEmpty()) hidden @endif>{{ __('site.playlists.songs_empty') }}</p>

            <ol class="pl-tracks__list" role="list" data-playlist-songs>
                @foreach ($songs as $song)
                    @php($index = $indexById[$song->id] ?? null)
                    <li class="pl-track" data-playlist-song="{{ $song->id }}" data-playlist-track @if ($index !== null) data-index="{{ $index }}" @endif>
                        @if ($index !== null)
                            <button type="button" class="pl-track__control" data-track-play aria-pressed="false" aria-label="{{ __('site.playlists.play_song', ['title' => $song->title]) }}">
                                <span class="pl-track__no">{{ Persian::digits($loop->iteration) }}</span>
                                <svg class="pl-track__icon pl-track__icon--play" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                <svg class="pl-track__icon pl-track__icon--pause" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                                <span class="pl-track__eq" aria-hidden="true"><i></i><i></i><i></i></span>
                            </button>
                        @else
                            <span class="pl-track__control pl-track__control--static"><span class="pl-track__no">{{ Persian::digits($loop->iteration) }}</span></span>
                        @endif

                        <span class="pl-track__cover" aria-hidden="true">
                            @if ($song->coverUrl())
                                <img src="{{ $song->coverUrl() }}" alt="" width="48" height="48" loading="lazy">
                            @else
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                            @endif
                        </span>

                        <span class="pl-track__text">
                            <a href="{{ route('songs.show', $song) }}" class="pl-track__title">{{ $song->title }}</a>
                            <span class="pl-track__artists">{{ $song->artists->isNotEmpty() ? $song->artistNames() : __('site.song.instrumental') }}</span>
                        </span>

                        <span class="pl-track__status">
                            <span class="pl-track__status-playing">{{ __('site.playlists.status_playing') }}</span>
                            <span class="pl-track__status-paused">{{ __('site.playlists.status_paused') }}</span>
                        </span>

                        <form
                            method="POST"
                            action="{{ route('dashboard.playlists.songs.destroy', [$playlist, $song]) }}"
                            class="pl-track__remove"
                            data-playlist-song-remove
                            data-confirm
                            data-confirm-variant="danger"
                            data-confirm-title="{{ __('site.playlists.remove_song_title') }}"
                            data-confirm-message="{{ __('site.playlists.remove_song_message', ['title' => $song->title, 'playlist' => $playlist->title]) }}"
                            data-confirm-button="{{ __('site.playlists.remove_song_button') }}"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger pl-track__remove-btn" aria-label="{{ __('site.playlists.remove_song_aria', ['title' => $song->title]) }}">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 10v6M14 10v6"/></svg>
                                <span class="pl-track__remove-text">{{ __('site.playlists.remove_short') }}</span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ol>
        </section>

        <p class="like-status" role="status" aria-live="polite" data-playlists-status></p>
    </section>

    <x-playlist.form-modal />
</x-layouts.dashboard>
