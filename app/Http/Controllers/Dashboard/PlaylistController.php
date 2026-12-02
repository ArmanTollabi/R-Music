<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\PlaylistRequest;
use App\Models\Playlist;
use App\Models\Song;
use App\Services\PlaylistService;
use App\Support\PlaylistQueue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** «پلی‌لیست‌های من» در داشبورد: فهرست، ساخت، ویرایش، حذف و برداشتن آهنگ. همه‌ی عملیات ایجکسی (JSON) با fallback ریدایرکت. */
class PlaylistController extends Controller
{
    public function index(Request $request): View
    {
        $playlists = $request->user()->playlists()
            ->withSongsCount()
            ->latest('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('dashboard.playlists.index', [
            'playlists' => $playlists,
            'max' => PlaylistService::MAX_PLAYLISTS,
        ]);
    }

    public function show(Playlist $playlist): View
    {
        Gate::authorize('update', $playlist);

        $songs = $playlist->songs()->published()->with(['artists', 'files'])->get();

        $queue = PlaylistQueue::build($songs);

        return view('dashboard.playlists.show', [
            'playlist' => $playlist->loadCount(['songs as songs_count' => fn ($query) => $query->published()]),
            'songs' => $songs,
            'tracks' => $queue['tracks'],
            'indexById' => $queue['indexById'],
        ]);
    }

    public function store(PlaylistRequest $request, PlaylistService $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Playlist::class);

        $playlist = $service->create($request->user(), $request->playlistData());
        $message = __('site.playlists.created');

        if (! $request->expectsJson()) {
            return redirect()->route('dashboard.playlists.show', $playlist)->with('success', $message);
        }

        return response()->json($this->response($playlist, $message), 201);
    }

    public function update(PlaylistRequest $request, Playlist $playlist, PlaylistService $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $playlist);

        $service->update($playlist, $request->playlistData(), $request->boolean('remove_cover'));
        $message = __('site.playlists.updated');

        if (! $request->expectsJson()) {
            return redirect()->route('dashboard.playlists.show', $playlist)->with('success', $message);
        }

        return response()->json($this->response($playlist, $message));
    }

    public function destroy(Request $request, Playlist $playlist, PlaylistService $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $playlist);

        $service->delete($playlist);
        $message = __('site.playlists.deleted');

        if (! $request->expectsJson()) {
            return redirect()->route('dashboard.playlists.index')->with('success', $message);
        }

        // صفحه‌ی بعد (فهرست پلی‌لیست‌ها) بدون بارگذاری کامل باز می‌شود و پیام را از فلش سشن به شکل toast نشان می‌دهد.
        $request->session()->flash('success', $message);

        return response()->json(['message' => $message, 'redirect' => route('dashboard.playlists.index')]);
    }

    /** برداشتن یک آهنگ از پلی‌لیست. */
    public function removeSong(Request $request, Playlist $playlist, Song $song, PlaylistService $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $playlist);

        $service->removeSong($playlist, $song);
        $message = __('site.playlists.song_removed');

        if (! $request->expectsJson()) {
            return back()->with('success', $message);
        }

        return response()->json([
            'message' => $message,
            'count' => $playlist->songs()->published()->count(),
        ]);
    }

    /** @return array<string, mixed> */
    private function response(Playlist $playlist, string $message): array
    {
        $playlist->refresh()->loadCount(['songs as songs_count' => fn ($query) => $query->published()]);

        return [
            'message' => $message,
            'playlist' => [
                'id' => $playlist->getKey(),
                'slug' => $playlist->slug,
                'title' => $playlist->title,
                'description' => $playlist->description,
                'visibility' => $playlist->visibility->value,
                'visibility_label' => $playlist->visibility->label(),
                'cover_url' => $playlist->coverUrl(),
                'songs_count' => $playlist->songs_count,
                'update_url' => route('dashboard.playlists.update', $playlist),
                'show_url' => route('dashboard.playlists.show', $playlist),
            ],
            'card' => view('components.playlist.dashboard-card', ['playlist' => $playlist])->render(),
        ];
    }
}
