<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithComment;
use App\Http\Requests\CommentStoreRequest;
use App\Models\Album;
use App\Services\CommentThread;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class AlbumCommentController extends Controller
{
    use RespondsWithComment;

    public function store(CommentStoreRequest $request, Album $album, CommentThread $thread): JsonResponse|RedirectResponse
    {
        return $this->storeComment($request, $album, 'albums.show', $thread);
    }
}
