<x-layouts.admin :title="__('admin.songs.create_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.songs.create_title') }}</h1>
    </div>

    @include('admin.songs._form', [
        'action' => route('admin.songs.store'),
        'method' => 'POST',
    ])
</x-layouts.admin>
