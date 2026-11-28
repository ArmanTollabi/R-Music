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
            {{-- پخش‌کننده‌ی پلی‌لیست (ظاهر رادیو). منطق: resources/js/modules/playlist-player.js --}}
            <section
                class="radio card playlist-player"
                aria-label="{{ __('site.playlists.player_title') }}"
                data-playlist-player
                data-tracks="{{ json_encode($tracks, JSON_UNESCAPED_UNICODE) }}"
                data-fallback-cover="{{ $playlist->coverUrl() }}"
                data-msg-idle="{{ __('site.playlists.player_idle') }}"
                data-msg-loading="{{ __('site.radio.loading') }}"
                data-msg-error="{{ __('site.radio.error') }}"
                data-msg-end="{{ __('site.playlists.player_end') }}"
                data-label-play="{{ __('site.radio.play') }}"
                data-label-pause="{{ __('site.radio.pause') }}"
            >
                <div class="radio__stage">
                    <div class="radio__cover" data-pl-cover>
                        <img alt="" width="240" height="240" hidden data-pl-image>
                        <svg class="radio__cover-icon" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                    </div>

                    <div class="radio__info" aria-live="polite">
                        <p class="radio__label">{{ __('site.radio.now_playing') }}</p>
                        <a href="#" class="radio__song" data-pl-title hidden></a>
                        <p class="radio__artists" data-pl-artists></p>
                        <p class="radio__status" data-pl-status role="status">{{ __('site.playlists.player_idle') }}</p>
                    </div>
                </div>

                <div class="radio__seek">
                    <span class="radio__time" data-pl-current dir="ltr">{{ __('site.radio.unknown_time') }}</span>
                    <input type="range" class="radio__range" min="0" max="100" step="1" value="0" disabled aria-label="{{ __('site.radio.seek') }}" data-pl-seek>
                    <span class="radio__time" data-pl-duration dir="ltr">{{ __('site.radio.unknown_time') }}</span>
                </div>

                <div class="radio__controls" dir="ltr">
                    <button type="button" class="radio__btn radio__btn--small playlist-player__mode" data-pl-shuffle aria-pressed="false" aria-label="{{ __('site.playlists.shuffle') }}">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 3h5v5"/><path d="M4 20 21 3"/><path d="M21 16v5h-5"/><path d="M15 15l6 6"/><path d="M4 4l5 5"/></svg>
                    </button>
                    <button type="button" class="radio__btn" data-pl-prev aria-label="{{ __('site.radio.previous') }}">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>
                    </button>
                    <button type="button" class="radio__btn radio__btn--main" data-pl-toggle aria-label="{{ __('site.radio.play') }}">
                        <svg data-icon-play width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                        <svg data-icon-pause width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" hidden><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                    </button>
                    <button type="button" class="radio__btn" data-pl-next aria-label="{{ __('site.radio.next') }}">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
                    </button>
                    <button type="button" class="radio__btn radio__btn--small playlist-player__mode" data-pl-repeat aria-pressed="false" aria-label="{{ __('site.playlists.repeat') }}">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/></svg>
                    </button>
                </div>

                <audio data-pl-audio preload="none"></audio>
            </section>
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
