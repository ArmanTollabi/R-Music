<x-layouts.admin :title="__('admin.artists.title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.artists.title') }}</h1>

        @can('create', \App\Models\Artist::class)
            <a href="{{ route('admin.artists.create') }}" class="btn btn-primary btn-compact">{{ __('admin.artists.create') }}</a>
        @endcan
    </div>

    <div class="table-wrap card">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.fields.name') }}</th>
                    <th scope="col">{{ __('admin.labels.birth_date') }}</th>
                    <th scope="col">{{ __('admin.labels.death_date') }}</th>
                    <th scope="col">{{ __('admin.labels.songs_count') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($artists as $artist)
                    <tr>
                        <td>{{ $artist->name }}</td>
                        <td>{{ $artist->birth_date ? \App\Support\Persian::date($artist->birth_date) : __('admin.none') }}</td>
                        <td>{{ $artist->death_date ? \App\Support\Persian::date($artist->death_date) : __('admin.none') }}</td>
                        <td>{{ \App\Support\Persian::digits($artist->songs_count) }}</td>
                        <td class="table__actions">
                            @can('update', $artist)
                                <a href="{{ route('admin.artists.edit', $artist) }}" class="btn btn-secondary btn-compact">{{ __('admin.edit') }}</a>
                            @endcan

                            @can('delete', $artist)
                                <form
                                    method="POST"
                                    action="{{ route('admin.artists.destroy', $artist) }}"
                                    class="inline-form"
                                    data-confirm
                                    data-confirm-variant="danger"
                                    data-confirm-title="{{ __('ui.delete.title') }}: {{ $artist->name }}"
                                    data-confirm-message="{{ __('admin.artists.delete_message') }}"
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
                        <td colspan="5" class="table__empty">{{ __('admin.artists.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $artists->links('pagination.admin') }}
</x-layouts.admin>
