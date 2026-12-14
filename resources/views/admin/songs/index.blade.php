<x-layouts.admin :title="__('admin.songs.title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.songs.title') }}</h1>

        @can('create', \App\Models\Song::class)
            <a href="{{ route('admin.songs.create') }}" class="btn btn-primary btn-compact">{{ __('admin.songs.create') }}</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('admin.songs.index') }}" class="admin-search" role="search">
        <label for="q" class="sr-only">{{ __('admin.songs.search_label') }}</label>
        <input id="q" name="q" type="search" value="{{ $term }}" placeholder="{{ __('admin.songs.search_label') }}" class="field">
        <button type="submit" class="btn btn-secondary">{{ __('admin.songs.search') }}</button>
    </form>

    <div class="table-wrap card">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.fields.title') }}</th>
                    <th scope="col">{{ __('admin.fields.artists') }}</th>
                    <th scope="col">{{ __('admin.fields.categories') }}</th>
                    <th scope="col">{{ __('admin.songs.status') }}</th>
                    <th scope="col">{{ __('admin.fields.published_at') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($songs as $song)
                    @php($state = $song->publicationState())
                    <tr>
                        <td><a href="{{ route('songs.show',$song) }}">{{$song->title}}</a></td>
                        <td>{{ $song->artists->isEmpty() ? __('admin.songs.instrumental') : $song->artists->pluck('name')->join('، ') }}</td>
                        <td>{{ $song->categories->pluck('name')->join('، ') }}</td>
                        <td><span class="badge badge--{{ $state->value }}">{{ $state->label() }}</span></td>
                        <td>{{ $song->published_at ? \App\Support\Persian::date($song->published_at, 'Y/m/d H:i') : __('admin.none') }}</td>
                        <td class="table__actions">
                            @can('update', $song)
                                <a href="{{ route('admin.songs.edit', $song) }}" class="btn btn-secondary btn-compact">{{ __('admin.edit') }}</a>
                            @endcan

                            @can('delete', $song)
                                <form
                                    method="POST"
                                    action="{{ route('admin.songs.destroy', $song) }}"
                                    class="inline-form"
                                    data-confirm
                                    data-confirm-variant="danger"
                                    data-confirm-title="{{ __('ui.delete.title') }}: {{ $song->title }}"
                                    data-confirm-message="{{ __('admin.songs.delete_message') }}"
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
                        <td colspan="6" class="table__empty">{{ __('admin.songs.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $songs->links('pagination.admin') }}
</x-layouts.admin>
