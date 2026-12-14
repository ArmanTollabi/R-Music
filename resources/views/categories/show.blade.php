<x-layouts.app
    :title="$category->name"
    :description="$category->meta_description ?: $category->name"
    :ogImage="$category->coverUrl()"
    :schema="$schema"
>
    <div class="container-page page-stack">
        <x-site.breadcrumbs :for="$category" />

        <header class="cat-hero">
            <div class="cat-hero__row">
                <span class="cat-card__icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                </span>
                <div>
                    @if ($category->parent)
                        <p class="page-kicker"><a href="{{ route('categories.show', $category->parent) }}">{{ __('site.category.parent', ['name' => $category->parent->name]) }}</a></p>
                    @endif
                    <h1 class="page-title">{{ $category->name }}</h1>
                    <p class="cat-hero__meta">{{ __('site.category.songs_count', ['count' => \App\Support\Persian::digits($songs->total())]) }}</p>
                </div>
            </div>

            <x-site.admin-actions :model="$category" :name="$category->name" :edit-url="route('admin.categories.edit', $category)" :destroy-url="route('admin.categories.destroy', $category)" :delete-message="__('admin.categories.delete_message')" />

            @if ($children->isNotEmpty())
                <nav class="cat-hero__sub" aria-label="{{ __('site.category.subcategories') }}">
                    <p class="cat-card__label">{{ __('site.category.subcategories') }}</p>
                    <ul class="chip-list" role="list">
                        @foreach ($children as $child)
                            <li>
                                <a href="{{ route('categories.show', $child) }}" class="chip chip--lg">
                                    {{ $child->name }}
                                    <span class="chip__count">{{ \App\Support\Persian::digits($child->songs_count) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </header>

        @if ($songs->isEmpty())
            <p class="empty-note">{{ __('site.category.empty') }}</p>
        @else
            <ul class="grid-list grid-list--songs" role="list">
                @foreach ($songs as $song)
                    <li><x-song-card :song="$song" /></li>
                @endforeach
            </ul>
            {{ $songs->links('pagination.site') }}
        @endif
    </div>
</x-layouts.app>
