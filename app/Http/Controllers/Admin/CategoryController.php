<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\PublicFileStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    private const COVER_DIRECTORY = 'categories';

    public function __construct(private readonly PublicFileStorage $files)
    {
    }

    public function index(): View
    {
        $categories = Category::query()
            ->with('parent')
            ->withCount('songs')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('admin.categories.create', $this->formData(new Category()));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['cover_token', 'remove_cover']);
        $data['cover_path'] = $this->files->replace(
            $request->validated('cover_token'),
            null,
            self::COVER_DIRECTORY,
            $request->user(),
        );

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', __('admin.categories.created'));
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.categories.edit', $this->formData($category));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->safe()->except(['cover_token', 'remove_cover']);
        $data['cover_path'] = $this->files->replace(
            $request->validated('cover_token'),
            $category->cover_path,
            self::COVER_DIRECTORY,
            $request->user(),
            $request->boolean('remove_cover'),
        );

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', __('admin.categories.updated'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $this->files->delete($category->cover_path);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', __('admin.categories.deleted'));
    }

    private function formData(Category $category): array
    {
        return [
            'category' => $category,
            'parents' => Category::query()
                ->roots()
                ->when($category->exists, fn ($query) => $query->whereKeyNot($category->getKey()))
                ->alphabetical()
                ->pluck('name', 'id')
                ->all(),
            'hasChildren' => $category->exists && $category->children()->exists(),
        ];
    }
}
