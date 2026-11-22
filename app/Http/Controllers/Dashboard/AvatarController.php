<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\AvatarRequest;
use App\Http\Requests\Dashboard\AvatarUploadRequest;
use App\Services\PublicFileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class AvatarController extends Controller
{
    private const DIRECTORY = 'avatars';

    /** مرحله‌ی ۱: تصویر برش‌خورده به‌صورت موقت ذخیره می‌شود. */
    public function store(AvatarUploadRequest $request, PublicFileStorage $files): JsonResponse
    {
        $files->purgeStaleTemporary();

        $token = $files->storeTemporary($request->file('image'), $request->user());

        return response()->json([
            'token' => $token,
            'url' => Storage::disk(PublicFileStorage::DISK)->url($token),
        ]);
    }

    /** مرحله‌ی ۲ (خودکار، ایجکسی): آواتار نهایی می‌شود یا حذف می‌شود. */
    public function update(AvatarRequest $request, PublicFileStorage $files): JsonResponse
    {
        $user = $request->user();

        $user->avatar_path = $files->replace(
            $request->validated('avatar_token'),
            $user->avatar_path,
            self::DIRECTORY,
            $user,
            $request->boolean('remove_avatar'),
        );
        $user->save();

        return response()->json([
            'url' => $user->avatarUrl(),
            'message' => $user->avatar_path ? __('site.account.avatar_saved') : __('site.account.avatar_removed'),
        ]);
    }
}
