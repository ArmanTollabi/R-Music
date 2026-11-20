<x-layouts.admin :title="__('admin.categories.edit_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.categories.edit_title') }}: {{ $category->name }}</h1>
    </div>

    @include('admin.categories._form', [
        'action' => route('admin.categories.update', $category),
        'method' => 'PUT',
    ])
</x-layouts.admin>
