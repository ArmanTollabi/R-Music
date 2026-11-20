<x-layouts.admin :title="__('admin.categories.create_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.categories.create_title') }}</h1>
    </div>

    @include('admin.categories._form', [
        'action' => route('admin.categories.store'),
        'method' => 'POST',
    ])
</x-layouts.admin>
