<x-layouts.admin :title="__('admin.albums.title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.albums.title') }}</h1>

        @can('create', \App\Models\Album::class)
            <a href="{{ route('admin.albums.create') }}" class="btn btn-primary btn-compact">{{ __('admin.albums.create') }}</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('admin.albums.index') }}" class="admin-search" role="search">
        <label for="q" class="sr-only">{{ __('admin.albums.search_label') }}</label>
        <input id="q" name="q" type="search" value="{{ $term }}" placeholder="{{ __('admin.albums.search_label') }}" class="field">
        <button type="submit" class="btn btn-secondary">{{ __('admin.songs.search') }}</button>
    </form>

    <div class="table-wrap card">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.fields.title') }}</th>
                    <th scope="col">{{ __('admin.fields.artists') }}</th>
                    <th scope="col">{{ __('admin.albums.tracks_count') }}</th>
                    <th scope="col">{{ __('admin.songs.status') }}</th>
                    <th scope="col">{{ __('admin.fields.published_at') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($albums as $album)
                    @php($state = $album->publicationState())
                    <tr>
                        <td>{{ $album->title }}</td>
                        <td>{{ $album->artists->isEmpty() ? __('admin.none') : $album->artists->pluck('name')->join('، ') }}</td>
                        <td>{{ \App\Support\Persian::digits($album->tracks_count) }}</td>
                        <td><span class="badge badge--{{ $state->value }}">{{ $state->label() }}</span></td>
                        <td>{{ $album->published_at ? \App\Support\Persian::date($album->published_at, 'Y/m/d H:i') : __('admin.none') }}</td>
                        <td class="table__actions">
                            @can('update', $album)
                                <a href="{{ route('admin.albums.edit', $album) }}" class="btn btn-secondary btn-compact">{{ __('admin.edit') }}</a>
                            @endcan

                            @can('delete', $album)
                                <form
                                    method="POST"
                                    action="{{ route('admin.albums.destroy', $album) }}"
                                    class="inline-form"
                                    data-confirm
                                    data-confirm-variant="danger"
                                    data-confirm-title="{{ __('ui.delete.title') }}: {{ $album->title }}"
                                    data-confirm-message="{{ __('admin.albums.delete_message') }}"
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
                        <td colspan="6" class="table__empty">{{ __('admin.albums.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $albums->links('pagination.admin') }}
</x-layouts.admin>
