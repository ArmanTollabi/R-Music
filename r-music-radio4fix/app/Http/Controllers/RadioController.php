<?php

namespace App\Http\Controllers;

use App\Models\Song;
use App\Support\Persian;
use App\Support\PlayerTrack;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RadioController extends Controller
{
    public function show(): View
    {
        return view('radio.show', [
            'songCount' => Persian::digits(Song::query()->playable()->count()),
        ]);
    }

    /** یک آهنگ تصادفی (به‌جز آهنگ جاری). رادیو همیشه کیفیت ۳۲۰ را پخش می‌کند و فقط اگر نبود، ۱۲۸ (یا هر فایل موجود). */
    public function next(Request $request): JsonResponse
    {
        $exclude = $request->integer('exclude');

        $song = Song::query()->playable()->whereKeyNot($exclude)->with(['artists', 'files'])->inRandomOrder()->first()
            ?? Song::query()->playable()->with(['artists', 'files'])->inRandomOrder()->first();

        if ($song === null) {
            return response()->json(['message' => __('site.radio.empty')], 404);
        }

        // thumb: کارت‌های کوچک؛ liked: وضعیت پسند کاربر واردشده (مهمان همیشه false).
        return response()->json(PlayerTrack::fromSong($song) + [
            'thumb' => PlayerTrack::thumbUrl($song),
            'like_url' => route('songs.like', $song),
            'unlike_url' => route('songs.unlike', $song),
            'liked' => $request->user()?->likedSongs()->whereKey($song->getKey())->exists() ?? false,
        ]);
    }
}
