<x-layouts.admin :title="__('admin.albums.create_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.albums.create_title') }}</h1>
    </div>

    @include('admin.albums._form', [
        'action' => route('admin.albums.store'),
        'method' => 'POST',
    ])
</x-layouts.admin>
