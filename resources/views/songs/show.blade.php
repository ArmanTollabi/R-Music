<x-layouts.app
    :title="$song->title.($song->artists->isNotEmpty() ? ' - '.$song->artistNames() : '')"
    :description="\Illuminate\Support\Str::limit(strip_tags((string) $song->lyrics), 150) ?: $song->title"
    :ogImage="$song->coverUrl()"
    ogType="music.song"
>
    <div class="container-page page-stack">
        <section class="song-hero card">
            <div class="song-hero__cover">
                @if ($song->coverUrl())
                    <img src="{{ $song->coverUrl() }}" alt="{{ $song->title }}" width="320" height="320">
                @else
                    <span class="profile__empty">{{ __('site.song.cover_empty') }}</span>
                @endif
            </div>

            <div class="song-hero__body">
                <h1 class="page-title">{{ $song->title }}</h1>

                <p class="song-hero__artists">
                    @if ($song->artists->isNotEmpty())
                        <span class="song-hero__label">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0"/><path d="M12 18v4"/></svg>
                            {{ $song->artists->count() > 1 ? __('site.song.artists_label_many') : __('site.song.artists_label_one') }}:
                        </span>
                        @foreach ($song->artists as $artist)
                            <a href="{{ route('artists.show', $artist) }}">{{ $artist->name }}</a>@if (! $loop->last)<span>،</span>@endif
                        @endforeach
                    @else
                        {{ __('site.song.instrumental') }}
                    @endif
                </p>

                <p class="song-hero__meta">
                    {{ __('site.song.published_at') }}: {{ \App\Support\Persian::date($song->published_at, 'j F Y') }}،
                    {{ __('site.song.at_time', ['time' => \App\Support\Persian::date($song->published_at, 'H:i')]) }}
                </p>

                <div class="song-hero__like">
                    @auth
                        <form
                            method="POST"
                            action="{{ $liked ? route('songs.unlike', $song) : route('songs.like', $song) }}"
                            class="inline-form"
                            data-like-form
                            data-like-url="{{ route('songs.like', $song) }}"
                            data-unlike-url="{{ route('songs.unlike', $song) }}"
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
                    <span class="song-hero__likes" data-like-count data-template="{{ __('site.like.count', ['count' => ':count']) }}">{{ __('site.like.count', ['count' => \App\Support\Persian::digits($song->liked_by_count)]) }}</span>
                    <p class="like-status" role="status" aria-live="polite" data-like-status></p>
                </div>

                <div class="song-hero__playlist">
                    @auth
                        <button type="button" class="btn btn-secondary btn-compact" data-picker-open aria-haspopup="dialog">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h13"/><path d="M3 12h13"/><path d="M3 18h7"/><path d="M19 14v6M16 17h6"/></svg>
                            {{ __('site.playlists.picker_open') }}
                        </button>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-secondary btn-compact">{{ __('site.playlists.picker_login') }}</a>
                    @endauth
                </div>

                @if ($song->categories->isNotEmpty())
                    <ul class="chip-list" role="list" aria-label="{{ __('site.song.categories') }}">
                        @foreach ($song->categories as $category)
                            <li><a href="{{ route('categories.show', $category) }}" class="chip">{{ $category->name }}</a></li>
                        @endforeach
                    </ul>
                @endif

                <x-site.admin-actions :model="$song" :name="$song->title" :edit-url="route('admin.songs.edit', $song)" :destroy-url="route('admin.songs.destroy', $song)" :delete-message="__('admin.songs.delete_message')" />

                @if ($song->files->isNotEmpty())
                    <audio class="song-hero__audio" controls preload="none" src="{{ $song->streamUrl($song->fileFor(\App\Enums\AudioQuality::Kbps128) ?? $song->files->first()) }}"></audio>

                    <div class="song-hero__downloads">
                        @foreach ($song->files->sortByDesc(fn ($f) => $f->quality->value) as $file)
                            <a href="{{ route('songs.download', [$song, $file->quality->value]) }}" class="btn {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}">
                                {{ __('site.song.download', ['quality' => $file->quality->label()]) }}
                                <span class="song-hero__size">({{ __('site.song.size', ['size' => \App\Support\Persian::megabytes($file->size_bytes)]) }})</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @if ($song->lyrics)
            <section class="card prose-block" aria-labelledby="sec-lyrics">
                <h2 id="sec-lyrics" class="section__title">{{ __('site.song.lyrics') }}</h2>
                <p class="lyrics">{{ $song->lyrics }}</p>
            </section>
        @endif

        @if ($related->isNotEmpty())
            <section class="section" aria-labelledby="sec-related">
                <div class="section__head">
                    <h2 id="sec-related" class="section__title">{{ __('site.song.related') }}</h2>
                </div>
                <x-song-carousel :songs="$related" :label="__('site.song.related')" />
            </section>
        @endif

        <x-site.comments :subject="$song" :action="route('songs.comments.store', $song)" :comments="$comments" :count="$commentsCount" :placeholder="__('site.comments.placeholder')" />
    </div>

    @auth
        <x-playlist.picker-modal :song="$song" />
        <x-playlist.form-modal />
    @endauth
</x-layouts.app>
