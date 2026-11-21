<x-layouts.admin :title="__('admin.users.title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.users.title') }}</h1>

        @can('manage', \App\Models\User::class)
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-compact">{{ __('admin.users.create') }}</a>
        @endcan
    </div>

    <nav class="tabs" aria-label="{{ __('admin.users.filters_label') }}">
        <a href="{{ route('admin.users.index', array_filter(['q' => $term])) }}" class="tabs__link" @if ($role === null) aria-current="page" @endif>
            {{ __('admin.users.filter_all') }}
            <span class="tabs__count">{{ \App\Support\Persian::digits($total) }}</span>
        </a>
        @foreach ($roles as $item)
            <a href="{{ route('admin.users.index', array_filter(['role' => $item->value, 'q' => $term])) }}" class="tabs__link" @if ($role === $item) aria-current="page" @endif>
                {{ $item->label() }}
                <span class="tabs__count">{{ \App\Support\Persian::digits($counts[$item->value] ?? 0) }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('admin.users.index') }}" class="admin-search" role="search">
        @if ($role)
            <input type="hidden" name="role" value="{{ $role->value }}">
        @endif
        <label for="q" class="sr-only">{{ __('admin.users.search_label') }}</label>
        <input id="q" name="q" type="search" value="{{ $term }}" placeholder="{{ __('admin.users.search_label') }}" class="field">
        <button type="submit" class="btn btn-secondary">{{ __('admin.users.search') }}</button>
    </form>

    <div class="table-wrap card">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.users.name') }}</th>
                    <th scope="col">{{ __('admin.users.email') }}</th>
                    <th scope="col">{{ __('admin.users.role') }}</th>
                    <th scope="col">{{ __('admin.users.comments') }}</th>
                    <th scope="col">{{ __('admin.users.joined') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $account)
                    <tr>
                        <td>
                            {{ $account->name }}
                            @if ($account->is(auth()->user()))
                                <span class="cell-note">{{ __('admin.users.you') }}</span>
                            @endif
                        </td>
                        <td dir="ltr" class="cell-ltr">{{ $account->email }}</td>
                        <td><span class="badge badge--{{ $account->role->value }}">{{ $account->role->label() }}</span></td>
                        <td>{{ \App\Support\Persian::digits($account->comments_count) }}</td>
                        <td>{{ \App\Support\Persian::date($account->created_at) }}</td>
                        <td class="table__actions">
                            @can('manage', \App\Models\User::class)
                                <a href="{{ route('admin.users.edit', $account) }}" class="btn btn-secondary btn-compact">{{ __('admin.edit') }}</a>
                            @endcan

                            @can('delete', $account)
                                <form
                                    method="POST"
                                    action="{{ route('admin.users.destroy', $account) }}"
                                    class="inline-form"
                                    data-confirm
                                    data-confirm-variant="danger"
                                    data-confirm-title="{{ __('ui.delete.title') }}: {{ $account->name }}"
                                    data-confirm-message="{{ __('admin.users.delete_message') }}"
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
                        <td colspan="6" class="table__empty">{{ __('admin.users.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links('pagination.admin') }}
</x-layouts.admin>
