<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StatsLiveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** تصویر امروز برای پنل «همین حالا». هر بار از پایگاه‌داده خوانده می‌شود و کش نمی‌شود. */
class StatsLiveController extends Controller
{
    public function __invoke(StatsLiveService $live): JsonResponse
    {
        Gate::authorize('viewStats', User::class);

        return response()
            ->json($live->snapshot())
            ->header('Cache-Control', 'no-store, private');
    }
}
