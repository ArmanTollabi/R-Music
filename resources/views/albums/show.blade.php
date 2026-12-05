@use('App\Support\Persian')
<x-layouts.app
    :title="$album->title.($album->artists->isNotEmpty() ? ' - '.$album->artistNames() : '')"
    :description="__('site.album.meta', ['title' => $album->title])"
    :ogImage="$album->coverUrl()"
    :schema="$schema"
    ogType="music.album"
>
    <div class="container-page page-stack">
        <x-site.breadcrumbs :for="$album" />

        <section class="song-hero card">
            <div class="song-hero__cover">
                @if ($album->coverUrl())
                    <img src="{{ $album->coverUrl() }}" alt="{{ $album->title }}" width="320" height="320">
                @else
                    <span class="profile__empty">{{ __('site.song.cover_empty') }}</span>
                @endif
            </div>

            <div class="song-hero__body">
                <h1 class="page-title">{{ $album->title }}</h1>

                <p class="song-hero__artists">
                    @if ($album->artists->isNotEmpty())
                        <span class="song-hero__label">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0"/><path d="M12 18v4"/></svg>
                            {{ $album->artists->count() > 1 ? __('site.song.artists_label_many') : __('site.song.artists_label_one') }}:
                        </span>
                        @foreach ($album->artists as $artist)
                            <a href="{{ route('artists.show', $artist) }}">{{ $artist->name }}</a>@if (! $loop->last)<span>،</span>@endif
                        @endforeach
                    @else
                        {{ __('site.album.no_artist') }}
                    @endif
                </p>

                <p class="song-hero__meta">
                    {{ __('site.song.published_at') }}: {{ \App\Support\Persian::date($album->published_at, 'j F Y') }}،
                    {{ __('site.song.at_time', ['time' => \App\Support\Persian::date($album->published_at, 'H:i')]) }}
                    @if ($album->tracks->isNotEmpty())
                        · {{ __('site.album.tracks_count', ['count' => Persian::digits($album->tracks->count())]) }}
                    @endif
                </p>

                @if ($album->categories->isNotEmpty())
                    <ul class="chip-list" role="list" aria-label="{{ __('site.song.categories') }}">
                        @foreach ($album->categories as $category)
                            <li><a href="{{ route('categories.show', $category) }}" class="chip">{{ $category->name }}</a></li>
                        @endforeach
                    </ul>
                @endif

                <x-site.admin-actions :model="$album" :name="$album->title" :edit-url="route('admin.albums.edit', $album)" :destroy-url="route('admin.albums.destroy', $album)" :delete-message="__('admin.albums.delete_message')" />

                @if ($album->archives->isNotEmpty())
                    <div class="song-hero__downloads">
                        @foreach ($album->archives as $archive)
                            <a href="{{ route('albums.download', [$album, $archive->quality->value]) }}" class="btn {{ $loop->first ? 'btn-primary' : 'btn-secondary' }}">
                                {{ __('site.album.download_album', ['quality' => $archive->quality->label()]) }}
                                <span class="song-hero__size">({{ __('site.song.size', ['size' => \App\Support\Persian::megabytes($archive->size_bytes)]) }})</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @if ($album->tracks->isNotEmpty())
            <section class="card prose-block" aria-labelledby="sec-tracks">
                <h2 id="sec-tracks" class="section__title">{{ __('site.album.tracks') }}</h2>

                <ol class="track-list" role="list">
                    @foreach ($album->tracks as $track)
                        <li class="track-item">
                            <span class="track-item__name">
                                <span class="track-item__no">{{ __('site.album.track_n', ['n' => Persian::digits($loop->iteration)]) }}</span>
                                <span class="track-item__title">{{ $track->title }}</span>
                            </span>

                            <span class="track-item__downloads">
                                @foreach ($track->files as $file)
                                    <a href="{{ route('albums.tracks.download', [$album, $track, $file->quality->value]) }}" class="btn {{ $loop->first ? 'btn-primary' : 'btn-secondary' }} btn-compact" aria-label="{{ __('site.album.download_track_label', ['title' => $track->title, 'quality' => $file->quality->label()]) }}">
                                        {{ __('site.album.download_track', ['quality' => $file->quality->label()]) }}
                                        <span class="song-hero__size">({{ __('site.song.size', ['size' => \App\Support\Persian::megabytes($file->size_bytes)]) }})</span>
                                    </a>
                                @endforeach
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <x-site.comments :subject="$album" :action="route('albums.comments.store', $album)" :comments="$comments" :count="$commentsCount" :placeholder="__('site.comments.placeholder_album')" />
    </div>
</x-layouts.app>
