<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StatsContentService;
use App\Services\StatsLiveService;
use App\Services\StatsService;
use App\Services\StatsTrafficService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StatsController extends Controller
{
    public function __invoke(Request $request, StatsService $stats, StatsContentService $content, StatsTrafficService $traffic, StatsLiveService $live): View
    {
        Gate::authorize('viewStats', User::class);

        $range = StatsService::normalizeRange($request->query('range'));

        return view('admin.stats', [
            'stats' => $stats->overview($range) + [
                'content' => $content->content($range),
                'traffic' => $traffic->forRange($range),
                'live' => $live->snapshot(),
            ],
        ]);
    }
}
