<x-layouts.admin :title="__('admin.categories.title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.categories.title') }}</h1>

        @can('create', \App\Models\Category::class)
            <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-compact">{{ __('admin.categories.create') }}</a>
        @endcan
    </div>

    <div class="table-wrap card">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.fields.name') }}</th>
                    <th scope="col">{{ __('admin.labels.parent') }}</th>
                    <th scope="col">{{ __('admin.labels.songs_count') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->parent?->name ?? __('admin.none') }}</td>
                        <td>{{ \App\Support\Persian::digits($category->songs_count) }}</td>
                        <td class="table__actions">
                            @can('update', $category)
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-secondary btn-compact">{{ __('admin.edit') }}</a>
                            @endcan

                            @can('delete', $category)
                                <form
                                    method="POST"
                                    action="{{ route('admin.categories.destroy', $category) }}"
                                    class="inline-form"
                                    data-confirm
                                    data-confirm-variant="danger"
                                    data-confirm-title="{{ __('ui.delete.title') }}: {{ $category->name }}"
                                    data-confirm-message="{{ __('admin.categories.delete_message') }}"
                                    data-confirm-button="{{ __('ui.delete.button') }}"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-compact">{{ __('admin.delete') }}</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="table__empty">{{ __('admin.categories.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $categories->links('pagination.admin') }}
</x-layouts.admin>
