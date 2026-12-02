<?php

namespace App\View\Components\Site;

use App\Models\Artist;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;

/**
 * هدر سایت. منوی دسته‌ها و خواننده‌ها هر بار مستقیم از دیتابیس خوانده می‌شود (بدون کش).
 * وضعیت «فعال» منوها هم اینجا حساب می‌شود تا blade فقط نمایش بدهد.
 */
class Header extends Component
{
    /** حداکثر تعداد گزینه در هر منوی کشویی؛ بقیه با «نمایش همه». */
    public const MENU_LIMIT = 8;

    /** @var Collection<int, Category> */
    public Collection $categories;

    /** @var Collection<int, Artist> */
    public Collection $artists;

    /** صفحه‌ی فعلی داخل بخش دسته‌بندی‌ها / خواننده‌ها است (فهرست یا یک مورد). */
    public bool $inCategories;

    public bool $inArtists;

    /** دسته‌ی بازشده‌ی فعلی، و دسته‌ی اصلی‌اش (برای زیردسته، والد هم فعال دیده شود). */
    public ?int $activeCategoryId = null;

    public ?int $activeRootId = null;

    public ?int $activeArtistId = null;

    public function __construct()
    {
        $request = request();

        $this->inCategories = $request->routeIs('categories.*');
        $this->inArtists = $request->routeIs('artists.*');

        $activeCategory = $request->routeIs('categories.show') ? $request->route('category') : null;
        $activeArtist = $request->routeIs('artists.show', 'artists.songs') ? $request->route('artist') : null;

        $this->activeCategoryId = $activeCategory instanceof Category ? $activeCategory->getKey() : null;
        $this->activeRootId = $activeCategory instanceof Category ? ($activeCategory->parent_id ?? $activeCategory->getKey()) : null;
        $this->activeArtistId = $activeArtist instanceof Artist ? $activeArtist->getKey() : null;

        $this->categories = Category::query()->roots()->with('children')->alphabetical()->limit(self::MENU_LIMIT)->get();
        $this->artists = Artist::query()->alphabetical()->limit(self::MENU_LIMIT)->get();

        // مورد فعال حتی اگر بین اولین‌های منو نباشد باید در منو دیده و فعال شود.
        if ($this->activeRootId !== null && ! $this->categories->contains('id', $this->activeRootId)) {
            $root = Category::query()->with('children')->find($this->activeRootId);
            if ($root) {
                $this->categories->push($root);
            }
        }

        if ($this->activeArtistId !== null && ! $this->artists->contains('id', $this->activeArtistId)) {
            $this->artists->push($activeArtist);
        }
    }

    /** زیرمنوی این دسته باز نمایش داده شود؟ (وقتی خودش یا یکی از زیردسته‌هایش فعال است.) */
    public function isExpanded(Category $category): bool
    {
        return $category->getKey() === $this->activeRootId && $category->children->isNotEmpty();
    }

    public function render(): View
    {
        return view('components.site.header');
    }
}
