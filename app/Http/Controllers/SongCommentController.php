<?php

namespace App\Http\Controllers;

use App\Enums\CommentStatus;
use App\Http\Requests\CommentStoreRequest;
use App\Models\Comment;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SongCommentController extends Controller
{
    public function store(CommentStoreRequest $request, Song $song): JsonResponse|RedirectResponse
    {
        abort_unless($song->isPublished(), 404);

        $user = $request->user();
        $parent = null;

        if ($request->filled('parent_id')) {
            $parent = Comment::query()->findOrFail($request->integer('parent_id'));
            // فقط به کامنتی که کاربر اجازه‌ی دیدنش را دارد و فقط یک سطح پاسخ: پاسخ به پاسخ زیر کامنت اصلی می‌رود.
            Gate::authorize('view', $parent);
            $parent = $parent->parent_id ? Comment::query()->findOrFail($parent->parent_id) : $parent;
        }

        $comment = $song->comments()->create([
            'user_id' => $user->getKey(),
            'parent_id' => $parent?->getKey(),
            'body' => $request->validated('body'),
            'status' => CommentStatus::Pending,
        ]);

        // کامنت نویسنده و سازنده بدون انتظار منتشر می‌شود.
        if ($user->isStaff()) {
            $comment->approveBy($user);
        }

        $message = $comment->isApproved() ? __('site.comments.published') : __('site.comments.pending_notice');

        if (! $request->expectsJson()) {
            return redirect()->to(route('songs.show', $song).'#comments')->with('success', $message);
        }

        return response()->json([
            'message' => $message,
            'approved' => $comment->isApproved(),
            'parent_id' => $parent?->getKey(),
            'html' => view('components.site.comment', ['comment' => $comment->load('user'), 'song' => $song, 'isReply' => $parent !== null])->render(),
        ], 201);
    }
}
