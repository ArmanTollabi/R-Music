<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** همان داده‌ی صفحه‌ی آمار، برای عوض‌کردن بازه بدون بارگذاری دوباره. هرگز کش نمی‌شود. */
class StatsDataController extends Controller
{
    public function __invoke(Request $request, StatsService $stats): JsonResponse
    {
        Gate::authorize('viewStats', User::class);

        return response()
            ->json($stats->overview(StatsService::normalizeRange($request->query('range'))))
            ->header('Cache-Control', 'no-store, private');
    }
}
