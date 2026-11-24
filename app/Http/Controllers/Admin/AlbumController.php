<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AudioQuality;
use App\Enums\PublicationState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AlbumRequest;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Services\AlbumService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AlbumController extends Controller
{
    public function __construct(private readonly AlbumService $albums)
    {
    }

    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        $albums = Album::query()
            ->with(['artists'])
            ->withCount('tracks')
            ->when($term !== '', fn ($query) => $query->titleContains($term))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.albums.index', compact('albums', 'term'));
    }

    public function create(): View
    {
        Gate::authorize('create', Album::class);

        return view('admin.albums.create', $this->formData(new Album()));
    }

    public function store(AlbumRequest $request): RedirectResponse
    {
        $this->albums->save(new Album(), $request->validated(), $request->user());

        return redirect()->route('admin.albums.index')->with('success', __('admin.albums.created'));
    }

    public function edit(Album $album): View
    {
        Gate::authorize('update', $album);

        return view('admin.albums.edit', $this->formData($album->load(['artists', 'categories', 'archives', 'tracks.files'])));
    }

    public function update(AlbumRequest $request, Album $album): RedirectResponse
    {
        $this->albums->save($album, $request->validated(), $request->user());

        return redirect()->route('admin.albums.index')->with('success', __('admin.albums.updated'));
    }

    public function destroy(Album $album): RedirectResponse
    {
        Gate::authorize('delete', $album);

        $this->albums->delete($album);

        return redirect()->route('admin.albums.index')->with('success', __('admin.albums.deleted'));
    }

    private function formData(Album $album): array
    {
        $rows = $this->trackRows($album);

        return [
            'album' => $album,
            'status' => $album->exists ? $album->publicationState()->value : PublicationState::Published->value,
            'statusOptions' => collect(PublicationState::cases())->mapWithKeys(fn (PublicationState $state) => [$state->value => $state->label()])->all(),
            'artistOptions' => Artist::query()->orderBy('name')->pluck('name', 'id')->all(),
            'categoryOptions' => Category::query()
                ->with('parent')
                ->get()
                ->mapWithKeys(fn (Category $category) => [
                    $category->id => $category->parent ? $category->parent->name.' › '.$category->name : $category->name,
                ])
                ->sort()
                ->all(),
            'selectedArtists' => $album->exists ? $album->artists->pluck('id')->all() : [],
            'selectedCategories' => $album->exists ? $album->categories->pluck('id')->all() : [],
            'audioQualities' => AudioQuality::cases(),
            'trackRows' => $rows,
            'nextTrackIndex' => $rows === [] ? 0 : max(array_keys($rows)) + 1,
        ];
    }

    /**
     * ردیف‌های آهنگ‌های تکی برای فرم. بعد از خطای اعتبارسنجی همان چیزی که کاربر فرستاده بود (با توکن‌های آپلود)
     * برمی‌گردد؛ وگرنه از دیتابیس می‌آید. کلید هر ردیف همان اندیس فیلدهاست (tracks[اندیس][...]).
     *
     * @return array<int, array{id: int|null, title: string, files: array<int, \App\Models\AlbumTrackFile|null>}>
     */
    private function trackRows(Album $album): array
    {
        $existing = $album->exists ? $album->tracks->keyBy('id') : collect();
        $old = old('tracks');
        $rows = [];

        if (is_array($old)) {
            foreach ($old as $key => $row) {
                $track = isset($row['id']) ? $existing->get((int) $row['id']) : null;
                $rows[(int) $key] = [
                    'id' => $track?->getKey(),
                    'title' => (string) ($row['title'] ?? ''),
                    'files' => $this->filesOf($track),
                ];
            }

            return $rows;
        }

        foreach ($existing->values() as $index => $track) {
            $rows[$index] = ['id' => $track->getKey(), 'title' => $track->title, 'files' => $this->filesOf($track)];
        }

        return $rows;
    }

    /** @return array<int, \App\Models\AlbumTrackFile|null> */
    private function filesOf(?\App\Models\AlbumTrack $track): array
    {
        $files = [];

        foreach (AudioQuality::cases() as $quality) {
            $files[$quality->value] = $track?->fileFor($quality);
        }

        return $files;
    }
}
