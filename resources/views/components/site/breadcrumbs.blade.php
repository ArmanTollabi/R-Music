<nav class="breadcrumbs" aria-label="{{ __('seo.breadcrumbs') }}">
    <ol class="breadcrumbs__list">
        @foreach ($crumbs as $crumb)
            <li class="breadcrumbs__item">
                @if ($loop->last)
                    <span class="breadcrumbs__current" aria-current="page">{{ $crumb['name'] }}</span>
                @else
                    <a href="{{ $crumb['url'] }}" class="breadcrumbs__link">{{ $crumb['name'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
