<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordListenRequest;
use App\Models\Song;
use App\Services\SongTraffic;
use Illuminate\Http\JsonResponse;

/** ثبت یک پخش معتبر. مهمان هم می‌تواند بزند؛ محدودیت تعداد روی مسیر است و چیزی از هویت کاربر ذخیره نمی‌شود. */
class SongListenController extends Controller
{
    public function store(RecordListenRequest $request, Song $song, SongTraffic $traffic): JsonResponse
    {
        abort_unless($song->isPublished() && $song->files()->exists(), 404);

        $traffic->recordPlay($song, $request->string('source')->toString());

        return response()->json(['ok' => true])->header('Cache-Control', 'no-store, private');
    }
}
