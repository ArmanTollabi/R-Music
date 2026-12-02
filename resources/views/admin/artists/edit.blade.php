<x-layouts.admin :title="__('admin.artists.edit_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.artists.edit_title') }}: {{ $artist->name }}</h1>
    </div>

    @include('admin.artists._form', [
        'action' => route('admin.artists.update', $artist),
        'method' => 'PUT',
    ])
</x-layouts.admin>
