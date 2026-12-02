@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="{{ __('admin.pagination.label') }}">
        @if ($paginator->onFirstPage())
            <span class="pagination__item is-disabled" aria-disabled="true">{{ __('admin.pagination.previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="pagination__item">{{ __('admin.pagination.previous') }}</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pagination__gap" aria-hidden="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pagination__item is-current" aria-current="page">{{ \App\Support\Persian::digits($page) }}</span>
                    @else
                        <a href="{{ $url }}" class="pagination__item">{{ \App\Support\Persian::digits($page) }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="pagination__item">{{ __('admin.pagination.next') }}</a>
        @else
            <span class="pagination__item is-disabled" aria-disabled="true">{{ __('admin.pagination.next') }}</span>
        @endif
    </nav>
@endif
