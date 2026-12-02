<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** پسند پلی‌لیست؛ همان قرارداد پسند آهنگ تا like.js بدون تغییر کار کند. فقط پلی‌لیست عمومی. */
class PlaylistLikeController extends Controller
{
    public function store(Request $request, Playlist $playlist): RedirectResponse|JsonResponse
    {
        abort_unless($playlist->isPublic(), 404);

        $request->user()->likedPlaylists()->syncWithoutDetaching([$playlist->getKey()]);

        return $this->respond($request, $playlist, true, __('site.like.playlist_added'));
    }

    /** برداشتن پسند همیشه ممکن است (حتی اگر پلی‌لیست بعداً خصوصی شده باشد). */
    public function destroy(Request $request, Playlist $playlist): RedirectResponse|JsonResponse
    {
        $request->user()->likedPlaylists()->detach($playlist->getKey());

        return $this->respond($request, $playlist, false, __('site.like.playlist_removed'));
    }

    private function respond(Request $request, Playlist $playlist, bool $liked, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'liked' => $liked,
                'count' => $playlist->likedBy()->count(),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
