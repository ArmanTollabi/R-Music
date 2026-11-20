<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArtistRequest;
use App\Models\Artist;
use App\Services\PublicFileStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ArtistController extends Controller
{
    private const PHOTO_DIRECTORY = 'artists';

    public function __construct(private readonly PublicFileStorage $files)
    {
    }

    public function index(): View
    {
        $artists = Artist::query()
            ->withCount('songs')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.artists.index', compact('artists'));
    }

    public function create(): View
    {
        Gate::authorize('create', Artist::class);

        return view('admin.artists.create', ['artist' => new Artist()]);
    }

    public function store(ArtistRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['photo', 'remove_photo']);
        $data['photo_path'] = $this->files->replace($request->file('photo'), null, self::PHOTO_DIRECTORY);

        Artist::create($data);

        return redirect()->route('admin.artists.index')->with('status', __('admin.artists.created'));
    }

    public function edit(Artist $artist): View
    {
        Gate::authorize('update', $artist);

        return view('admin.artists.edit', compact('artist'));
    }

    public function update(ArtistRequest $request, Artist $artist): RedirectResponse
    {
        $data = $request->safe()->except(['photo', 'remove_photo']);
        $data['photo_path'] = $this->files->replace(
            $request->file('photo'),
            $artist->photo_path,
            self::PHOTO_DIRECTORY,
            $request->boolean('remove_photo'),
        );

        $artist->update($data);

        return redirect()->route('admin.artists.index')->with('status', __('admin.artists.updated'));
    }

    public function destroy(Artist $artist): RedirectResponse
    {
        Gate::authorize('delete', $artist);

        $this->files->delete($artist->photo_path);
        $artist->delete();

        return redirect()->route('admin.artists.index')->with('status', __('admin.artists.deleted'));
    }
}
