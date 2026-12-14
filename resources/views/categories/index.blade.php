<x-layouts.app :title="__('site.category.all')" :description="__('site.category.all')">
    <div class="container-page page-stack">
        <header class="page-head">
            <h1 class="page-title">{{ __('site.category.all') }}</h1>
            <p class="page-lead">{{ __('site.category.lead') }}</p>
        </header>

        @if ($categories->isEmpty())
            <p class="empty-note">{{ __('site.nav.no_categories') }}</p>
        @else
            <ul class="cat-grid" role="list">
                @foreach ($categories as $category)
                    <li>
                        <article class="cat-card">
                            <a href="{{ route('categories.show', $category) }}" class="cat-card__head">
                                {{-- کاور دسته یا گرادیان پیش‌فرض --}}
                                <span class="cat-card__backdrop" aria-hidden="true">
                                    <x-site.cover :model="$category" :size="400" sizes="(min-width: 64rem) 33vw, (min-width: 40rem) 50vw, 100vw" />
                                </span>
                                <span class="cat-card__icon" aria-hidden="true">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                                </span>
                                <span class="cat-card__title">
                                    <span class="cat-card__name">{{ $category->name }}</span>
                                    <span class="cat-card__count">{{ __('site.category.songs_count', ['count' => \App\Support\Persian::digits($category->songs_count)]) }}</span>
                                </span>
                            </a>

                            <div class="cat-card__body">
                                @if ($category->children->isNotEmpty())
                                    <p class="cat-card__label">{{ __('site.category.subcategories') }}</p>
                                    <ul class="chip-list" role="list">
                                        @foreach ($category->children as $child)
                                            <li>
                                                <a href="{{ route('categories.show', $child) }}" class="chip">
                                                    {{ $child->name }}
                                                    <span class="chip__count">{{ \App\Support\Persian::digits($child->songs_count) }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="cat-card__none">{{ __('site.category.no_children') }}</p>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
