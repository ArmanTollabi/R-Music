<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Support\Seo\Schema;
use Illuminate\Contracts\View\View;

class ArtistController extends Controller
{
    /** تعداد آثار نمایش‌داده‌شده در کاروسل پروفایل. */
    private const WORKS = 6;

    public function index(): View
    {
        return view('artists.index', [
            'artists' => Artist::query()->alphabetical()->paginate(24),
        ]);
    }

    public function show(Artist $artist): View
    {
        return view('artists.show', [
            'artist' => $artist,
            'schema' => Schema::forArtist($artist),
            'works' => $artist->songs()->published()->latestPublished()->with('artists')->limit(self::WORKS)->get(),
            // دکمه‌ی «مشاهده‌ی تمام آهنگ‌ها» فقط وقتی آثار از کاروسل بیشتر است.
            'hasMoreWorks' => $artist->songs()->published()->count() > self::WORKS,
        ]);
    }

    /** همه‌ی آثار منتشرشده‌ی خواننده، صفحه‌به‌صفحه. */
    public function songs(Artist $artist): View
    {
        return view('artists.songs', [
            'artist' => $artist,
            'songs' => $artist->songs()->published()->latestPublished()->with('artists')->paginate(24)->withQueryString(),
        ]);
    }
}
