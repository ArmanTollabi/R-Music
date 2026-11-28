@php
    $digits = fn ($value) => \App\Support\Persian::digits($value);
    $isOwner = auth()->check() && $playlist->isOwnedBy(auth()->user());
@endphp
<x-layouts.app
    :title="$playlist->title"
    :description="$playlist->description ?: __('site.playlists.show_meta', ['title' => $playlist->title, 'name' => $playlist->user->name])"
    :ogImage="$playlist->coverUrl()"
    ogType="music.playlist"
>
    <div class="container-page page-stack">
        <section class="song-hero card">
            <div class="song-hero__cover">
                @if ($playlist->coverUrl())
                    <img src="{{ $playlist->coverUrl() }}" alt="{{ $playlist->title }}" width="320" height="320">
                @else
                    <x-playlist.cover :playlist="$playlist" size="fill" />
                @endif
            </div>

            <div class="song-hero__body">
                <h1 class="page-title">{{ $playlist->title }}</h1>

                <p class="song-hero__artists playlist-owner">
                    <x-account.mini-avatar :user="$playlist->user" size="sm" />
                    <span>{{ __('site.playlists.by', ['name' => $playlist->user->name]) }}</span>
                </p>

                @if ($playlist->description)
                    <p class="playlist-head__desc">{{ $playlist->description }}</p>
                @endif

                <p class="song-hero__meta">
                    {{ __('site.playlists.created_at') }}: {{ \App\Support\Persian::date($playlist->created_at, 'j F Y') }}
                    · {{ __('site.playlists.songs_count', ['count' => $digits($songs->count())]) }}
                    · {{ __('site.like.count', ['count' => $digits($playlist->liked_by_count)]) }}
                    @if (! $playlist->isPublic())
                        · <span class="badge-pill">{{ $playlist->visibility->label() }}</span>
                    @endif
                </p>

                @if ($isOwner)
                    <div class="admin-actions">
                        <a href="{{ route('dashboard.playlists.show', $playlist) }}" class="btn btn-secondary btn-compact">{{ __('site.playlists.manage') }}</a>
                    </div>
                @elseif (auth()->check() && auth()->user()->can('delete', $playlist))
                    <div class="admin-actions">
                        <form
                            method="POST"
                            action="{{ route('dashboard.playlists.destroy', $playlist) }}"
                            class="inline-form"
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
                @endif
            </div>
        </section>

        <section class="card prose-block" aria-labelledby="sec-tracks">
            <h2 id="sec-tracks" class="section__title">{{ __('site.playlists.songs_title') }}</h2>

            @if ($songs->isEmpty())
                <p class="empty-note">{{ __('site.playlists.show_empty') }}</p>
            @else
                <ol class="track-list" role="list">
                    @foreach ($songs as $song)
                        <li class="track-item" data-playlist-track>
                            <span class="track-item__name">
                                <span class="track-item__no">{{ $digits($loop->iteration) }}</span>
                                <a href="{{ route('songs.show', $song) }}" class="track-item__title">{{ $song->title }}</a>
                                <span class="track-item__artists">{{ $song->artists->isNotEmpty() ? $song->artistNames() : __('site.song.instrumental') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
</x-layouts.app>
