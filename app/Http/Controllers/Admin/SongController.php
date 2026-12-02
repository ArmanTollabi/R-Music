<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AudioQuality;
use App\Enums\PublicationState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SongRequest;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Services\SongService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SongController extends Controller
{
    public function __construct(private readonly SongService $songs)
    {
    }

    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        $songs = Song::query()
            ->with(['artists', 'categories'])
            ->when($term !== '', fn ($query) => $query->titleContains($term))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.songs.index', compact('songs', 'term'));
    }

    public function create(): View
    {
        Gate::authorize('create', Song::class);

        return view('admin.songs.create', $this->formData(new Song()));
    }

    public function store(SongRequest $request): RedirectResponse
    {
        $this->songs->save(new Song(), $request->validated(), $request->user());

        return redirect()->route('admin.songs.index')->with('success', __('admin.songs.created'));
    }

    public function edit(Song $song): View
    {
        Gate::authorize('update', $song);

        return view('admin.songs.edit', $this->formData($song->load(['artists', 'categories', 'files'])));
    }

    public function update(SongRequest $request, Song $song): RedirectResponse
    {
        $this->songs->save($song, $request->validated(), $request->user());

        return redirect()->route('admin.songs.index')->with('success', __('admin.songs.updated'));
    }

    public function destroy(Song $song): RedirectResponse
    {
        Gate::authorize('delete', $song);

        $this->songs->delete($song);

        return redirect()->route('admin.songs.index')->with('success', __('admin.songs.deleted'));
    }

    private function formData(Song $song): array
    {
        return [
            'song' => $song,
            'status' => $song->exists ? $song->publicationState()->value : PublicationState::Published->value,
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
            'selectedArtists' => $song->exists ? $song->artists->pluck('id')->all() : [],
            'selectedCategories' => $song->exists ? $song->categories->pluck('id')->all() : [],
            'audioQualities' => AudioQuality::cases(),
        ];
    }
}
