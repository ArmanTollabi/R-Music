<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\Song;
use App\Services\PlaylistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** افزودن آهنگ به پلی‌لیست‌های کاربر و فهرست مودال «افزودن به پلی‌لیست» در صفحه‌ی آهنگ. */
class PlaylistSongController extends Controller
{
    /** فهرست پلی‌لیست‌های کاربر برای این آهنگ (HTML آماده‌ی مودال)؛ هر بار تازه از دیتابیس. */
    public function picker(Request $request, Song $song, PlaylistService $service): JsonResponse
    {
        abort_unless($song->isPublished(), 404);

        $playlists = $service->forPicker($request->user(), $song);

        return response()->json([
            'count' => $playlists->count(),
            'html' => $playlists
                ->map(fn (Playlist $playlist) => view('components.playlist.picker-item', ['playlist' => $playlist, 'song' => $song])->render())
                ->implode(''),
        ]);
    }

    public function store(Request $request, Playlist $playlist, Song $song, PlaylistService $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $playlist);

        // آهنگ غیرمنتشرشده یا پر بودن پلی‌لیست: ValidationException (۴۲۲ با پیام فارسی).
        $added = $service->addSong($playlist, $song);

        $message = $added
            ? __('site.playlists.song_added', ['playlist' => $playlist->title])
            : __('site.playlists.song_exists', ['playlist' => $playlist->title]);

        if (! $request->expectsJson()) {
            return back()->with('success', $message);
        }

        return response()->json([
            'message' => $message,
            'added' => $added,
            'count' => $playlist->songs()->published()->count(),
        ]);
    }
}
