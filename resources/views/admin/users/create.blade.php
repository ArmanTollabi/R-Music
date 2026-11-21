<x-layouts.admin :title="__('admin.users.create_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.users.create_title') }}</h1>
    </div>

    @include('admin.users._form', [
        'action' => route('admin.users.store'),
        'method' => 'POST',
    ])
</x-layouts.admin>
