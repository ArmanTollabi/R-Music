<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** کمترین طول عبارت جستجو. زیر این مقدار هیچ جستجویی انجام نمی‌شود (سمت سرور هم). */
    public const MIN_LENGTH = 2;

    /** حداکثر تعداد آهنگ در پاسخ ایجکسی؛ بقیه فقط در صفحه‌ی «همه‌ی نتایج» می‌آیند. */
    public const LIMIT = 7;

    /** از این تعداد نتیجه بیشتر باشد، لینک «مشاهده‌ی همه‌ی نتایج» نشان داده می‌شود. */
    public const VIEW_ALL_AFTER = 3;

    /** جستجو در عنوان آهنگ، متن آهنگ و نام خواننده؛ فقط آهنگ‌های منتشرشده. */
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return response()->json(['results' => [], 'total' => 0, 'all_url' => null]);
        }

        $query = Song::query()->published()->search($term);

        $total = (clone $query)->count();

        $songs = $query->latestPublished()->with('artists')->limit(self::LIMIT)->get();

        return response()->json([
            'total' => $total,
            'all_url' => $total > self::VIEW_ALL_AFTER ? route('search.results', ['q' => $term]) : null,
            'results' => $songs->map(fn (Song $song) => [
                'title' => $song->title,
                'artists' => $song->artistNames(),
                'url' => route('songs.show', $song),
                'cover' => $song->coverUrl(),
            ])->all(),
        ]);
    }
}
