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
                    @if (! $playlist->isPublic())
                        · <span class="badge-pill">{{ $playlist->visibility->label() }}</span>
                    @endif
                </p>

                @if ($playlist->isPublic())
                    <div class="song-hero__like">
                        @auth
                            <form
                                method="POST"
                                action="{{ $liked ? route('playlists.unlike', $playlist) : route('playlists.like', $playlist) }}"
                                class="inline-form"
                                data-like-form
                                data-like-url="{{ route('playlists.like', $playlist) }}"
                                data-unlike-url="{{ route('playlists.unlike', $playlist) }}"
                                data-liked="{{ $liked ? '1' : '0' }}"
                                data-label-add="{{ __('site.like.add') }}"
                                data-label-remove="{{ __('site.like.remove') }}"
                                data-msg-error="{{ __('site.like.error') }}"
                                data-login-url="{{ route('login') }}"
                            >
                                @csrf
                                @if ($liked) @method('DELETE') @endif
                                <button type="submit" class="btn btn-secondary btn-compact like-btn @if ($liked) is-liked @endif" aria-pressed="{{ $liked ? 'true' : 'false' }}" data-like-button>
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="{{ $liked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-like-icon><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                                    <span data-like-label>{{ $liked ? __('site.like.remove') : __('site.like.add') }}</span>
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-secondary btn-compact like-btn">{{ __('site.like.login') }}</a>
                        @endauth
                        <span class="song-hero__likes" data-like-count data-template="{{ __('site.like.count', ['count' => ':count']) }}">{{ __('site.like.count', ['count' => $digits($playlist->liked_by_count)]) }}</span>
                        <p class="like-status" role="status" aria-live="polite" data-like-status></p>
                    </div>
                @endif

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

        @if (count($tracks) > 0)
            <x-playlist.player :tracks="$tracks" :playlist="$playlist" />
        @endif

        <section class="card prose-block" aria-labelledby="sec-tracks">
            <h2 id="sec-tracks" class="section__title">{{ __('site.playlists.songs_title') }}</h2>

            @if ($songs->isEmpty())
                <p class="empty-note">{{ __('site.playlists.show_empty') }}</p>
            @else
                <ol class="track-list" role="list">
                    @foreach ($songs as $song)
                        @php($index = $indexById[$song->id] ?? null)
                        <li class="track-item" data-playlist-track @if ($index !== null) data-index="{{ $index }}" @endif>
                            <span class="track-item__name">
                                @if ($index !== null)
                                    <button type="button" class="track-play" data-track-play aria-label="{{ __('site.playlists.play_song', ['title' => $song->title]) }}">
                                        <svg class="track-play__play" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                        <svg class="track-play__pause" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                                    </button>
                                @endif
                                <span class="track-item__no">{{ $digits($loop->iteration) }}</span>
                                <a href="{{ route('songs.show', $song) }}" class="track-item__title">{{ $song->title }}</a>
                                <span class="track-item__artists">{{ $song->artists->isNotEmpty() ? $song->artistNames() : __('site.song.instrumental') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        @if ($comments !== null)
            <x-site.comments :subject="$playlist" :action="route('playlists.comments.store', $playlist)" :comments="$comments" :count="$commentsCount" :placeholder="__('site.comments.placeholder_playlist')" />
        @endif
    </div>
</x-layouts.app>
