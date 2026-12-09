<x-layouts.admin :title="__('admin.stats.title')">
    {{-- داده‌ی اولیه برای رسم نمودارها؛ همان JSON که endpoint بازه‌ها می‌دهد. منطق: resources/js/modules/stats.js --}}
    <div
        class="stats"
        data-stats
        data-url="{{ route('admin.stats.data') }}"
        data-initial='@json($stats, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT)'
    >
        <div class="admin-page__head stats__head">
            <div>
                <h1 class="admin-page__title">{{ __('admin.stats.title') }}</h1>
                <p class="stats__sub">
                    <span data-stats-range-label>{{ $stats['range']['label'] }}</span>
                    <span class="stats__updated" data-stats-updated>{{ $stats['updated'] }}</span>
                </p>
            </div>

            <div class="stats-range" role="group" aria-label="{{ __('admin.stats.range_group') }}" data-stats-range>
                @foreach ($stats['range']['options'] as $option)
                    <button type="button" class="stats-range__btn" data-days="{{ $option['days'] }}" aria-pressed="{{ $option['days'] === $stats['range']['days'] ? 'true' : 'false' }}">
                        {{ $option['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <p class="stats__error" role="alert" data-stats-error hidden>
            {{ __('admin.stats.error') }}
        </p>

        <section class="stats-insights" aria-label="{{ __('admin.stats.insights') }}">
            <ul class="stats-insights__list" data-stats-insights>
                @foreach ($stats['insights'] as $insight)
                    <li class="stats-insights__item stats-insights__item--{{ $insight['key'] }}">
                        @isset($insight['href'])
                            <a href="{{ $insight['href'] }}">{{ $insight['text'] }}</a>
                        @else
                            {{ $insight['text'] }}
                        @endisset
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="stat-grid">
            @foreach ($stats['kpis'] as $kpi)
                <x-admin.stat-card :kpi="$kpi" />
            @endforeach
        </div>

        <div class="stats-panels">
            <section class="stats-panel card" aria-labelledby="stats-activity-title">
                <div class="stats-panel__head">
                    <h2 id="stats-activity-title" class="stats-panel__title">{{ __('admin.stats.activity_chart') }}</h2>
                    <div class="sc-legend" role="group" aria-label="{{ __('admin.stats.legend') }}" data-stats-legend></div>
                </div>

                <p class="stats-panel__hint">{{ __('admin.stats.activity_chart_hint') }}</p>

                <div class="sc-host" data-stats-chart data-label="{{ __('admin.stats.activity_chart') }}"></div>

                <details class="stats-table">
                    <summary>{{ __('admin.stats.table_toggle') }}</summary>
                    <div class="stats-table__scroll" data-stats-table data-date-label="{{ __('admin.stats.table_date') }}"></div>
                </details>
            </section>

            <section class="stats-panel card" aria-labelledby="stats-comments-title">
                <h2 id="stats-comments-title" class="stats-panel__title">{{ __('admin.stats.comments_status') }}</h2>

                <div class="sc-donut" data-stats-donut data-total-label="{{ __('admin.stats.comments_total') }}" role="img" aria-label="{{ __('admin.stats.comments_status') }}"></div>

                <ul class="sc-donut-legend" data-stats-donut-legend>
                    @foreach ($stats['comments']['items'] as $item)
                        <li>
                            <span class="sc-swatch sc-swatch--{{ $item['key'] }}" aria-hidden="true"></span>
                            <span class="sc-donut-legend__label">{{ $item['label'] }}</span>
                            <strong>{{ $item['display'] }}</strong>
                            <span class="sc-donut-legend__pct">{{ $item['percent_display'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</x-layouts.admin>
