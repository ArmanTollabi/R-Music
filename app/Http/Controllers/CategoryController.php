<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Song;
use App\Support\Seo\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class CategoryController extends Controller
{
    public function index(): View
    {
        // تعداد آهنگ‌های منتشرشده‌ی هر دسته (و زیردسته‌هایش) برای نمایش روی کارت‌ها.
        $published = fn (Builder $query) => $query->published();

        $categories = Category::query()
            ->roots()
            ->with(['children' => fn ($query) => $query->withCount(['songs as songs_count' => $published])])
            ->alphabetical()
            ->get();

        // شمار هر دسته‌ی اصلی، همان عددی است که صفحه‌ی خودش نشان می‌دهد: آهنگ‌های خودش و زیردسته‌هایش، بدون شمارش تکراری.
        $categories->each(function (Category $category) {
            $ids = $category->children->pluck('id')->push($category->getKey());
            $category->setAttribute('songs_count', Song::query()->published()->inCategories($ids)->count());
        });

        return view('categories.index', ['categories' => $categories]);
    }

    public function show(Category $category): View
    {
        // دسته‌ی اصلی، آهنگ‌های زیردسته‌هایش را هم نشان می‌دهد.
        $category->load('parent');
        $ids = $category->children()->pluck('id')->push($category->getKey());

        $published = fn (Builder $query) => $query->published();

        return view('categories.show', [
            'category' => $category,
            'schema' => Schema::forCategory($category),
            'children' => $category->children()->withCount(['songs as songs_count' => $published])->get(),
            'songs' => Song::query()
                ->published()
                ->inCategories($ids)
                ->latestPublished()
                ->with('artists')
                ->paginate(24),
        ]);
    }
}
