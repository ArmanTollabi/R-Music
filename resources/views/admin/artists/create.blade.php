<x-layouts.admin :title="__('admin.artists.create_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.artists.create_title') }}</h1>
    </div>

    @include('admin.artists._form', [
        'action' => route('admin.artists.store'),
        'method' => 'POST',
    ])
</x-layouts.admin>
