<x-layouts.app :title="__('site.home.title')" :description="__('site.description')">
    <div class="container-page page-stack">
        <h1 class="sr-only">{{ __('site.name') }} — {{ __('site.home.title') }}</h1>

        @if ($suggestions->isEmpty() && $sections->isEmpty())
            <p class="empty-note">{{ __('site.home.no_songs') }}</p>
        @endif

        @if ($suggestions->isNotEmpty())
            <section class="section" aria-labelledby="sec-suggest">
                <div class="section__head">
                    <h2 id="sec-suggest" class="section__title">{{ __('site.home.suggestions') }}</h2>
                </div>
                <x-song-carousel :songs="$suggestions" :label="__('site.home.suggestions')" />
            </section>
        @endif

        @foreach ($sections as $category)
            <section class="section" aria-labelledby="sec-cat-{{ $category->id }}">
                <div class="section__head">
                    <h2 id="sec-cat-{{ $category->id }}" class="section__title">
                        <a href="{{ route('categories.show', $category) }}">{{ $category->name }}</a>
                    </h2>
                    <a href="{{ route('categories.show', $category) }}" class="section__all">{{ __('site.home.view_all') }}</a>
                </div>
                <x-song-carousel :songs="$category->latestSongs" :label="$category->name" />
            </section>
        @endforeach
    </div>
</x-layouts.app>
