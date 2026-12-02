<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AudioUploadRequest;
use App\Services\PublicFileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class AudioUploadController extends Controller
{
    /** فایل mp3 را موقت ذخیره می‌کند. ذخیره‌ی نهایی هنگام ارسال فرم آهنگ انجام می‌شود. */
    public function store(AudioUploadRequest $request, PublicFileStorage $files): JsonResponse
    {
        $files->purgeStaleTemporary();

        $file = $request->file('audio');
        $token = $files->storeTemporaryNamed($file, $request->user());

        return response()->json([
            'token' => $token,
            'url' => Storage::disk(PublicFileStorage::DISK)->url($token),
            'name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
        ]);
    }
}
