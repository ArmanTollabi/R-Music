<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentUpdateRequest;
use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** ویرایش و حذف کامنت از صفحه‌های عمومی (صاحب کامنت و سازنده). */
class CommentManageController extends Controller
{
    public function update(CommentUpdateRequest $request, Comment $comment): JsonResponse|RedirectResponse
    {
        $comment->update([
            'body' => $request->validated('body'),
            'edited_at' => now(),
        ]);

        $message = __('site.comments.updated');

        if (! $request->expectsJson()) {
            return redirect()->to($this->backUrl($comment).'#comment-'.$comment->getKey())->with('success', $message);
        }

        return response()->json(['message' => $message, 'body' => $comment->body, 'edited' => true]);
    }

    public function destroy(Request $request, Comment $comment): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $url = $this->backUrl($comment);
        // شمارنده فقط تأییدشده‌ها را می‌شمارد؛ پاسخ‌های کامنت هم همراه آن حذف می‌شوند.
        $removed = ($comment->isApproved() ? 1 : 0) + $comment->replies()->approved()->count();

        $comment->delete();

        $message = __('site.comments.deleted');

        if (! $request->expectsJson()) {
            return redirect()->to($url.'#comments')->with('success', $message);
        }

        return response()->json(['message' => $message, 'removed' => $removed]);
    }

    /** صفحه‌ی آهنگ، آلبوم یا پلی‌لیستی که کامنت زیر آن است. */
    private function backUrl(Comment $comment): string
    {
        return match ($comment->subjectKind()) {
            'song' => route('songs.show', $comment->song),
            'album' => route('albums.show', $comment->album),
            default => route('playlists.show', $comment->playlist),
        };
    }
}
