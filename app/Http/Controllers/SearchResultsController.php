<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchResultsController extends Controller
{
    /** صفحه‌ی «همه‌ی نتایج» جستجو (با صفحه‌بندی). */
    public function __invoke(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $valid = mb_strlen($term) >= SearchController::MIN_LENGTH;

        $songs = $valid
            ? Song::query()->published()->search($term)->latestPublished()->with('artists')->paginate(24)->withQueryString()
            : null;

        return view('search.results', ['term' => $term, 'valid' => $valid, 'songs' => $songs]);
    }
}
