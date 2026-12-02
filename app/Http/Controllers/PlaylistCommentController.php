<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithComment;
use App\Http\Requests\CommentStoreRequest;
use App\Models\Playlist;
use App\Services\CommentThread;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PlaylistCommentController extends Controller
{
    use RespondsWithComment;

    /** کامنت فقط زیر پلی‌لیست عمومی (isPublished = عمومی)؛ خصوصی ۴۰۴ می‌دهد. */
    public function store(CommentStoreRequest $request, Playlist $playlist, CommentThread $thread): JsonResponse|RedirectResponse
    {
        return $this->storeComment($request, $playlist, 'playlists.show', $thread);
    }
}
