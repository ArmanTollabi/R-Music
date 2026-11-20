<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class StatsController extends Controller
{
    /** «تازه» یعنی در این تعداد روز اخیر. */
    private const WINDOW_DAYS = 7;

    public function __invoke(): View
    {
        Gate::authorize('viewStats', User::class);

        $since = now()->subDays(self::WINDOW_DAYS);

        return view('admin.stats', [
            'windowDays' => self::WINDOW_DAYS,
            'newUsers' => User::query()->where('created_at', '>=', $since)->count(),
            'pendingComments' => Comment::query()->pending()->count(),
            'newSongs' => Song::query()->published()->where('published_at', '>=', $since)->count(),
            'totalUsers' => User::query()->count(),
            'totalSongs' => Song::query()->published()->count(),
        ]);
    }
}
