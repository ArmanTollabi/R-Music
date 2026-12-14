<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\SettingRequest;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Setting;
use App\Models\Song;
use App\Support\Seo\Schema;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /** تعداد دسته‌هایی که در صفحه‌ی اصلی نشان داده می‌شوند. */
    private const CATEGORY_SECTIONS = 5;

    /** حداکثر تعداد آهنگ در کاروسل هر دسته. */
    private const SONGS_PER_CATEGORY = 6;

    /** تعداد پلی‌لیست‌های کاروسل «پلی‌لیست کاربران». */
    private const PLAYLISTS_LIMIT = 12;

    public function index(): View
    {
        $count = (int) Setting::get(Setting::DAILY_SUGGESTIONS_COUNT, 6);
        $count = max(SettingRequest::MIN_SUGGESTIONS, min(SettingRequest::MAX_SUGGESTIONS, $count));

        // فقط دسته‌هایی که آهنگ منتشرشده دارند، به ترتیب تازه‌ترین آهنگ؛ دسته‌ی خالی اصلاً نمی‌آید.
        $sections = Category::query()
            ->withPublishedSongsByRecent()
            ->limit(self::CATEGORY_SECTIONS)
            ->get();

        // آهنگ‌های همه‌ی این دسته‌ها یک‌جا (نه یک کوئری برای هر دسته).
        Category::loadLatestSongs($sections, self::SONGS_PER_CATEGORY);

        return view('home', [
            'schema' => Schema::forHome(),
            'suggestions' => Song::query()->dailyPick($count)->with('artists')->get(),
            'sections' => $sections,
            // جدیدترین پلی‌لیست‌های عمومی که آهنگ منتشرشده دارند.
            'playlists' => Playlist::query()
                ->publicOnly()
                ->hasPublishedSongs()
                ->with('user')
                ->withSongsCount()
                ->newest()
                ->limit(self::PLAYLISTS_LIMIT)
                ->get(),
        ]);
    }
}
