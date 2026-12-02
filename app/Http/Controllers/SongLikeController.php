<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SongLikeController extends Controller
{
    /** پسندیدن؛ با درخواست ایجکسی JSON برمی‌گرداند و بدون آن (فرم ساده) به صفحه‌ی قبل برمی‌گردد. */
    public function store(Request $request, Song $song): RedirectResponse|JsonResponse
    {
        abort_unless($song->isPublished(), 404);

        $request->user()->likedSongs()->syncWithoutDetaching([$song->getKey()]);

        return $this->respond($request, $song, true, __('site.like.added'));
    }

    public function destroy(Request $request, Song $song): RedirectResponse|JsonResponse
    {
        $request->user()->likedSongs()->detach($song->getKey());

        return $this->respond($request, $song, false, __('site.like.removed'));
    }

    private function respond(Request $request, Song $song, bool $liked, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'liked' => $liked,
                'count' => $song->likedBy()->count(),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
