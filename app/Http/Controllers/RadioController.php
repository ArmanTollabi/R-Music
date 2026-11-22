<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RadioController extends Controller
{
    public function show(): View
    {
        return view('radio.show');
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

        $file = $song->bestFile();

        return response()->json([
            'id' => $song->id,
            'title' => $song->title,
            'artists' => $song->artists->pluck('name')->all(),
            'url' => route('songs.show', $song),
            'cover' => $song->coverUrl(),
            'src' => $song->streamUrl($file),
        ]);
    }
}
