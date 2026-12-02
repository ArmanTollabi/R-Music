<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use App\Services\StatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class StatsController extends Controller
{
    /** «تازه» یعنی در این تعداد روز اخیر. */
    private const WINDOW_DAYS = 7;

    /** بازه‌ی نمودار فعالیت. */
    private const CHART_DAYS = 30;

    public function __invoke(StatsService $stats): View
    {
        Gate::authorize('viewStats', User::class);

        $since = now()->subDays(self::WINDOW_DAYS);

        return view('admin.stats', [
            'windowDays' => self::WINDOW_DAYS,
            'chartDays' => self::CHART_DAYS,
            'newUsers' => User::query()->where('created_at', '>=', $since)->count(),
            'pendingComments' => Comment::query()->pending()->count(),
            'newSongs' => Song::query()->published()->where('published_at', '>=', $since)->count(),
            'totalUsers' => User::query()->count(),
            'totalSongs' => Song::query()->published()->count(),
            'activityChart' => $stats->activity(self::CHART_DAYS),
            'commentsChart' => $stats->commentStatus(),
        ]);
    }
}
