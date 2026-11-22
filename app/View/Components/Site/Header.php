<?php

namespace App\View\Components\Site;

use App\Models\Artist;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;

/** هدر سایت. منوی دسته‌ها و خواننده‌ها هر بار مستقیم از دیتابیس خوانده می‌شود (بدون کش). */
class Header extends Component
{
    /** حداکثر تعداد گزینه در هر منوی کشویی؛ بیشتر از آن «نمایش همه». */
    public const MENU_LIMIT = 8;

    /** @var Collection<int, Category> */
    public Collection $categories;

    public bool $moreCategories;

    /** @var Collection<int, Artist> */
    public Collection $artists;

    public bool $moreArtists;

    public function __construct()
    {
        $categories = Category::query()->roots()->with('children')->alphabetical()->limit(self::MENU_LIMIT + 1)->get();
        $this->moreCategories = $categories->count() > self::MENU_LIMIT;
        $this->categories = $categories->take(self::MENU_LIMIT);

        $artists = Artist::query()->alphabetical()->limit(self::MENU_LIMIT + 1)->get();
        $this->moreArtists = $artists->count() > self::MENU_LIMIT;
        $this->artists = $artists->take(self::MENU_LIMIT);
    }

    public function render(): View
    {
        return view('components.site.header');
    }
}
