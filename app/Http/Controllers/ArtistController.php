<?php

namespace App\Http\Controllers;

use App\Models\Artist;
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
            'works' => $artist->songs()->published()->latestPublished()->with('artists')->limit(self::WORKS)->get(),
        ]);
    }
}
