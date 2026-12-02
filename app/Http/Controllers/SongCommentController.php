<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithComment;
use App\Http\Requests\CommentStoreRequest;
use App\Models\Song;
use App\Services\CommentThread;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class SongCommentController extends Controller
{
    use RespondsWithComment;

    public function store(CommentStoreRequest $request, Song $song, CommentThread $thread): JsonResponse|RedirectResponse
    {
        return $this->storeComment($request, $song, 'songs.show', $thread);
    }
}
