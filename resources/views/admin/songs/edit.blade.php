<x-layouts.admin :title="__('admin.songs.edit_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.songs.edit_title') }}: {{ $song->title }}</h1>
    </div>

    @include('admin.songs._form', [
        'action' => route('admin.songs.update', $song),
        'method' => 'PUT',
    ])
</x-layouts.admin>
