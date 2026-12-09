@props(['kpi'])

{{-- کارت شاخص آمار. قلاب‌های data-kpi-* را modules/stats.js هنگام عوض‌شدن بازه به‌روز می‌کند. --}}
<article class="stat-card card @if ($kpi['key'] === 'pending') stat-card--action @endif" data-kpi="{{ $kpi['key'] }}">
    <h2 class="stat-card__label">{{ $kpi['label'] }}</h2>
    <p class="stat-card__value" data-kpi-value>{{ $kpi['display'] }}</p>

    @if ($kpi['key'] === 'pending')
        <a href="{{ $kpi['href'] }}" class="stat-card__link">{{ $kpi['cta'] }}</a>
    @else
        <p class="stat-delta stat-delta--{{ $kpi['delta']['direction'] }}" data-kpi-delta>
            <span class="stat-delta__arrow" aria-hidden="true"></span>
            <span class="stat-delta__text" aria-hidden="true" data-kpi-delta-text>{{ $kpi['delta']['display'] }}</span>
            <span class="sr-only" data-kpi-delta-label>{{ $kpi['delta']['label'] }}</span>
        </p>

        <svg class="spark" data-kpi-spark viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true" focusable="false"></svg>

        <p class="stat-card__foot">
            <span data-kpi-total-label>{{ $kpi['total_label'] }}</span>
            <strong data-kpi-total>{{ $kpi['total_display'] }}</strong>
        </p>
    @endif
</article>
