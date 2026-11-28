<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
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

    public function show(Playlist $playlist): View
    {
        // پلی‌لیست خصوصی برای غیرصاحب وجود ندارد (۴۰۴، نه ۴۰۳؛ تا وجودش لو نرود).
        abort_unless(Gate::allows('view', $playlist), 404);

        $playlist->load('user')->loadCount('likedBy');

        return view('playlists.show', [
            'playlist' => $playlist,
            'songs' => $playlist->songs()->published()->with('artists')->get(),
        ]);
    }
}
