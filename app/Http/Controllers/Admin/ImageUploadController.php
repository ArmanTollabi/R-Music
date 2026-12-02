<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImageUploadRequest;
use App\Services\PublicFileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class ImageUploadController extends Controller
{
    /** تصویر برش‌خورده را موقت ذخیره می‌کند. ذخیره‌ی نهایی هنگام ارسال فرم اصلی انجام می‌شود. */
    public function store(ImageUploadRequest $request, PublicFileStorage $files): JsonResponse
    {
        $files->purgeStaleTemporary();

        $token = $files->storeTemporary($request->file('image'), $request->user());

        return response()->json([
            'token' => $token,
            'url' => Storage::disk(PublicFileStorage::DISK)->url($token),
        ]);
    }
}
