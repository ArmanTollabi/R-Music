<x-layouts.admin :title="__('admin.albums.edit_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.albums.edit_title') }}</h1>
    </div>

    @include('admin.albums._form', [
        'action' => route('admin.albums.update', $album),
        'method' => 'PUT',
    ])
</x-layouts.admin>
