<x-layouts.dashboard :title="__('site.playlists.my_title')">
    <section class="card dash-card" aria-labelledby="dash-playlists" data-playlists-root data-page="index" data-max="{{ $max }}" data-msg-error="{{ __('site.playlists.error') }}" data-msg-deleted="{{ __('site.playlists.deleted') }}">
        <header class="dash-head">
            <div>
                <h1 id="dash-playlists" class="section__title">{{ __('site.playlists.my_title') }}</h1>
                <p class="dash-head__meta" data-playlists-meta>{{ __('site.playlists.my_count', ['count' => \App\Support\Persian::digits($playlists->count()), 'max' => \App\Support\Persian::digits($max)]) }}</p>
            </div>
            <button type="button" class="btn btn-primary" data-playlist-open data-mode="create">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                {{ __('site.playlists.create') }}
            </button>
        </header>

        <div class="playlists-empty" data-playlists-empty @if ($playlists->isNotEmpty()) hidden @endif>
            <x-playlist.cover :playlist="new \App\Models\Playlist" size="lg" />
            <p class="playlists-empty__title">{{ __('site.playlists.empty_title') }}</p>
            <p class="playlists-empty__text">{{ __('site.playlists.empty_text') }}</p>
            <button type="button" class="btn btn-primary" data-playlist-open data-mode="create">{{ __('site.playlists.create_first') }}</button>
        </div>

        <ul class="playlist-grid" role="list" data-playlists-grid @if ($playlists->isEmpty()) hidden @endif>
            @foreach ($playlists as $playlist)
                <x-playlist.dashboard-card :playlist="$playlist" />
            @endforeach
        </ul>

        <p class="like-status" role="status" aria-live="polite" data-playlists-status></p>
    </section>

    <x-playlist.form-modal />
</x-layouts.dashboard>
