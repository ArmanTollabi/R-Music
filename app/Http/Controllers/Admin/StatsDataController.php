<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StatsContentService;
use App\Services\StatsLiveService;
use App\Services\StatsService;
use App\Services\StatsTrafficService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** همان داده‌ی صفحه‌ی آمار، برای عوض‌کردن بازه بدون بارگذاری دوباره. هرگز کش نمی‌شود. */
class StatsDataController extends Controller
{
    public function __invoke(Request $request, StatsService $stats, StatsContentService $content, StatsTrafficService $traffic, StatsLiveService $live): JsonResponse
    {
        Gate::authorize('viewStats', User::class);

        $range = StatsService::normalizeRange($request->query('range'));

        return response()
            ->json($stats->overview($range) + [
                'content' => $content->content($range),
                'traffic' => $traffic->forRange($range),
                'live' => $live->snapshot(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
