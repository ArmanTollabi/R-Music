<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    /** آهنگ‌های پسندشده‌ی کاربر (تازه‌ترین پسند اول). آهنگ‌های منتشرنشده نمایش داده نمی‌شوند. */
    public function index(Request $request): View
    {
        $songs = $request->user()
            ->likedSongs()
            ->published()
            ->with('artists')
            ->orderByPivot('created_at', 'desc')
            ->paginate(24);

        return view('dashboard.likes', ['songs' => $songs]);
    }
}
