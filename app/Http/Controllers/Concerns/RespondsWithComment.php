<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\CommentStoreRequest;
use App\Models\Album;
use App\Models\Playlist;
use App\Models\Song;
use App\Services\CommentThread;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/** ثبت کامنت زیر آهنگ یا آلبوم (پاسخ JSON برای ایجکس، ریدایرکت برای حالت بدون جاوااسکریپت). */
trait RespondsWithComment
{
    protected function storeComment(CommentStoreRequest $request, Song|Album|Playlist $subject, string $showRoute, CommentThread $thread): JsonResponse|RedirectResponse
    {
        abort_unless($subject->isPublished(), 404);

        [$comment, $parent] = $thread->post(
            $subject,
            $request->user(),
            $request->validated('body'),
            $request->filled('parent_id') ? $request->integer('parent_id') : null,
        );

        $message = $comment->isApproved() ? __('site.comments.published') : __('site.comments.pending_notice');

        if (! $request->expectsJson()) {
            return redirect()->to(route($showRoute, $subject).'#comments')->with('success', $message);
        }

        return response()->json([
            'message' => $message,
            'approved' => $comment->isApproved(),
            'parent_id' => $parent?->getKey(),
            'html' => view('components.site.comment', ['comment' => $comment->load('user'), 'isReply' => $parent !== null])->render(),
        ], 201);
    }
}
