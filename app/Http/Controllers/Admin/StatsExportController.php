<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StatsContentService;
use App\Services\StatsCsv;
use App\Services\StatsLiveService;
use App\Services\StatsService;
use App\Services\StatsTrafficService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** همان آمار صفحه، به‌صورت CSV. کش نمی‌شود و فقط سازنده می‌بیند. */
class StatsExportController extends Controller
{
    public function __invoke(
        Request $request,
        StatsService $stats,
        StatsContentService $content,
        StatsTrafficService $traffic,
        StatsLiveService $live,
        StatsCsv $csv,
    ): Response {
        Gate::authorize('viewStats', User::class);

        $range = StatsService::normalizeRange($request->query('range'));
        $payload = $stats->overview($range) + [
            'content' => $content->content($range),
            'traffic' => $traffic->forRange($range),
            'live' => $live->snapshot(),
        ];

        $days = $payload['range']['days'];

        return response($csv->render($payload), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="stats-'.$days.'.csv"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
