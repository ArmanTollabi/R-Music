<x-layouts.app
    :title="$artist->name"
    :description="$artist->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $artist->bio), 150)"
    :ogImage="$artist->photoUrl()"
    :schema="$schema"
    ogType="profile"
>
    <div class="container-page page-stack">
        <x-site.breadcrumbs :for="$artist" />

        <section class="profile card">
            <div class="profile__photo">
                @if ($artist->photoUrl())
                    <img src="{{ $artist->photoUrl() }}" alt="{{ $artist->name }}" width="320" height="320">
                @else
                    <span class="profile__empty">{{ __('site.artist.photo_empty') }}</span>
                @endif
            </div>

            <div class="profile__body">
                <h1 class="profile__name">{{ $artist->name }}</h1>

                <dl class="profile__facts">
                    @if ($artist->birth_date)
                        <div>
                            <dt>{{ __('site.artist.born') }}</dt>
                            <dd>{{ \App\Support\Persian::date($artist->birth_date, 'j F Y') }}</dd>
                        </div>
                    @endif
                    @if ($artist->death_date)
                        <div>
                            <dt>{{ __('site.artist.died') }}</dt>
                            <dd>{{ \App\Support\Persian::date($artist->death_date, 'j F Y') }}</dd>
                        </div>
                    @endif
                </dl>

                <x-site.admin-actions :model="$artist" :name="$artist->name" :edit-url="route('admin.artists.edit', $artist)" :destroy-url="route('admin.artists.destroy', $artist)" :delete-message="__('admin.artists.delete_message')" />

                @if ($artist->bio)
                    <h2 class="profile__bio-title">{{ __('site.artist.bio') }}</h2>
                    <p class="profile__bio">{{ $artist->bio }}</p>
                @endif
            </div>
        </section>

        <section class="section" aria-labelledby="sec-works">
            <div class="section__head">
                <h2 id="sec-works" class="section__title">{{ __('site.artist.works') }}</h2>
                @if ($hasMoreWorks)
                    <a href="{{ route('artists.songs', $artist) }}" class="section__all">{{ __('site.artist.view_all_songs') }}</a>
                @endif
            </div>
            @if ($works->isEmpty())
                <p class="empty-note">{{ __('site.artist.no_works') }}</p>
            @else
                <x-song-carousel :songs="$works" :label="__('site.artist.works')" />
            @endif
        </section>
    </div>
</x-layouts.app>
