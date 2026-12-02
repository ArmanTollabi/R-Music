<x-layouts.admin :title="__('admin.users.edit_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.users.edit_title') }}: {{ $account->name }}</h1>
    </div>

    @include('admin.users._form', [
        'action' => route('admin.users.update', $account),
        'method' => 'PUT',
    ])
</x-layouts.admin>
