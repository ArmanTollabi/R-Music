<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\SettingRequest;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Song;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /** تعداد دسته‌هایی که در صفحه‌ی اصلی نشان داده می‌شوند. */
    private const CATEGORY_SECTIONS = 5;

    /** حداکثر تعداد آهنگ در کاروسل هر دسته. */
    private const SONGS_PER_CATEGORY = 6;

    public function index(): View
    {
        $count = (int) Setting::get(Setting::DAILY_SUGGESTIONS_COUNT, 6);
        $count = max(SettingRequest::MIN_SUGGESTIONS, min(SettingRequest::MAX_SUGGESTIONS, $count));

        // فقط دسته‌هایی که آهنگ منتشرشده دارند، به ترتیب تازه‌ترین آهنگ؛ دسته‌ی خالی اصلاً نمی‌آید.
        $sections = Category::query()
            ->withPublishedSongsByRecent()
            ->limit(self::CATEGORY_SECTIONS)
            ->get()
            ->each(function (Category $category) {
                $category->setRelation(
                    'latestSongs',
                    $category->songs()->published()->latestPublished()->with('artists')->limit(self::SONGS_PER_CATEGORY)->get(),
                );
            });

        return view('home', [
            'suggestions' => Song::query()->randomPick($count)->with('artists')->get(),
            'sections' => $sections,
        ]);
    }
}
