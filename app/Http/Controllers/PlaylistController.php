<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use App\Models\Song;
use App\Services\CommentThread;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** صفحه‌های عمومی پلی‌لیست‌ها. فقط پلی‌لیست عمومی (برای صاحبش، خصوصی هم) دیده می‌شود. */
class PlaylistController extends Controller
{
    private const PER_PAGE = 12;

    public const SORTS = ['newest', 'popular'];

    public function index(Request $request): View
    {
        $sort = in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'newest';

        $playlists = Playlist::query()
            ->publicOnly()
            ->hasPublishedSongs()
            ->with('user')
            ->withSongsCount()
            ->withCount('likedBy')
            ->when(
                $sort === 'popular',
                fn ($query) => $query->orderByDesc('liked_by_count')->orderByDesc('id'),
                fn ($query) => $query->newest(),
            )
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('playlists.index', ['playlists' => $playlists, 'sort' => $sort, 'sorts' => self::SORTS]);
    }

    public function show(Playlist $playlist, CommentThread $thread): View
    {
        // پلی‌لیست خصوصی برای غیرصاحب وجود ندارد (۴۰۴، نه ۴۰۳؛ تا وجودش لو نرود).
        abort_unless(Gate::allows('view', $playlist), 404);

        $playlist->load('user')->loadCount('likedBy');

        $songs = $playlist->songs()->published()->with(['artists', 'files'])->get();

        // صف پخش: فقط آهنگ‌هایی که فایل صوتی دارند، به ترتیب پلی‌لیست. indexById جای هر آهنگ را در صف نشان می‌دهد.
        $queue = $songs->filter(fn (Song $song) => $song->bestFile() !== null)->values();

        $user = auth()->user();
        $interactive = $playlist->isPublic();

        return view('playlists.show', [
            'playlist' => $playlist,
            'liked' => $user !== null && $playlist->likedBy()->whereKey($user->getKey())->exists(),
            // کامنت فقط زیر پلی‌لیست عمومی است؛ برای خصوصی (فقط صاحب می‌بیند) نمایش داده نمی‌شود.
            'comments' => $interactive ? $thread->page($playlist, $user) : null,
            'commentsCount' => $interactive ? $thread->approvedCount($playlist) : 0,
            'songs' => $songs,
            'tracks' => $queue->map(fn (Song $song) => [
                'id' => $song->getKey(),
                'title' => $song->title,
                'artists' => $song->artists->pluck('name')->all(),
                'url' => route('songs.show', $song),
                'cover' => $song->coverUrl(),
                'src' => $song->streamUrl($song->bestFile()),
            ])->all(),
            'indexById' => $queue->pluck('id')->flip()->all(),
        ]);
    }
}
