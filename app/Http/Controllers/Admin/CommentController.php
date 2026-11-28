<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CommentRequest;
use App\Http\Requests\Admin\CommentStatusRequest;
use App\Models\Comment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    private const FILTERS = ['pending', 'approved', 'all'];

    public function index(Request $request): View
    {
        $filter = in_array($request->query('status'), self::FILTERS, true) ? $request->query('status') : 'pending';
        $term = trim((string) $request->query('q', ''));

        $comments = Comment::query()
            ->with(['user', 'song', 'album', 'playlist', 'parent.user'])
            ->when($filter === 'pending', fn ($query) => $query->pending())
            ->when($filter === 'approved', fn ($query) => $query->approved())
            ->when($term !== '', fn ($query) => $query->matching($term))
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'pending' => Comment::query()->pending()->count(),
            'approved' => Comment::query()->approved()->count(),
        ];
        $counts['all'] = $counts['pending'] + $counts['approved'];

        return view('admin.comments.index', [
            'comments' => $comments,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'term' => $term,
            'counts' => $counts,
        ]);
    }

    public function edit(Comment $comment): View
    {
        Gate::authorize('update', $comment);

        return view('admin.comments.edit', ['comment' => $comment->load(['user', 'song', 'album', 'playlist', 'parent.user'])]);
    }

    public function update(CommentRequest $request, Comment $comment): RedirectResponse
    {
        $comment->update(['body' => $request->validated('body')]);

        return redirect()
            ->route('admin.comments.index', ['status' => 'approved'])
            ->with('success', __('admin.comments.updated'));
    }

    public function status(CommentStatusRequest $request, Comment $comment): RedirectResponse
    {
        if (CommentStatus::from($request->validated('status')) === CommentStatus::Approved) {
            $comment->approveBy($request->user());
            $message = __('admin.comments.approved');
        } else {
            $comment->markPending();
            $message = __('admin.comments.unapproved');
        }

        return back()->with('success', $message);
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return back()->with('success', __('admin.comments.deleted'));
    }
}
