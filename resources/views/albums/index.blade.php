<x-layouts.app :title="__('site.album.index_title')" :description="__('site.album.index_lead')">
    <div class="container-page page-stack">
        <header class="page-head">
            <h1 class="page-title">{{ __('site.album.index_title') }}</h1>
            <p class="page-lead">{{ __('site.album.index_lead') }}</p>
        </header>

        @if ($albums->isEmpty())
            <p class="empty-note">{{ __('site.album.empty') }}</p>
        @else
            <ul class="grid-list grid-list--songs" role="list">
                @foreach ($albums as $album)
                    <li><x-album-card :album="$album" /></li>
                @endforeach
            </ul>
            {{ $albums->links('pagination.site') }}
        @endif
    </div>
</x-layouts.app>
