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

            <div class="stats__tools">
                <div class="stats-range" role="group" aria-label="{{ __('admin.stats.range_group') }}" data-stats-range>
                    @foreach ($stats['range']['options'] as $option)
                        <button type="button" class="stats-range__btn" data-days="{{ $option['days'] }}" aria-pressed="{{ $option['days'] === $stats['range']['days'] ? 'true' : 'false' }}">
                            {{ $option['label'] }}
                        </button>
                    @endforeach
                </div>

                <div class="stats__actions">
                    <a class="stats-action" data-stats-export href="{{ route('admin.stats.export', ['range' => $stats['range']['days']]) }}">{{ __('stats_export.download') }}</a>
                    <button type="button" class="stats-action" data-stats-print>{{ __('stats_export.print') }}</button>
                </div>
            </div>
        </div>

        <p class="stats__error" role="alert" data-stats-error hidden>
            {{ __('admin.stats.error') }}
        </p>

        <section
            class="stats-live card"
            aria-labelledby="stats-live-title"
            data-stats-live
            data-live-url="{{ route('admin.stats.live') }}"
            aria-live="polite"
        >
            <div class="stats-live__head">
                <h2 id="stats-live-title" class="stats-panel__title">{{ __('stats_live.title') }}</h2>
                <p class="stats-live__when">
                    <span class="stats-live__pulse" aria-hidden="true"></span>
                    <span data-live-clock>{{ $stats['live']['clock'] }}</span>
                    <span data-live-day>{{ $stats['live']['day_label'] }}</span>
                </p>
            </div>

            <p class="stats-live__error" data-live-error hidden>{{ __('stats_live.error') }}</p>

            <dl class="stats-live__meters">
                <div>
                    <dt>{{ __('stats_live.listens') }}</dt>
                    <dd data-live-listens>{{ $stats['live']['listens_display'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('stats_live.hour') }}</dt>
                    <dd data-live-hour>{{ $stats['live']['hour_display'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('stats_live.downloads') }}</dt>
                    <dd data-live-downloads>{{ $stats['live']['downloads_display'] }}</dd>
                </div>
            </dl>

            <p class="stats-live__empty" data-live-empty @unless ($stats['live']['empty']) hidden @endunless>{{ __('stats_live.empty') }}</p>

            <div class="stats-live__top" data-live-top data-top-label="{{ __('stats_live.top') }}">
                @if ($stats['live']['top'])
                    <span class="stats-live__top-label">{{ __('stats_live.top') }}</span>
                    <a class="stats-live__top-link" href="{{ $stats['live']['top']['href'] }}">{{ $stats['live']['top']['title'] }}</a>
                    <strong>{{ $stats['live']['top']['display'] }}</strong>
                @endif
            </div>

            <svg class="spark stats-live__spark" data-live-spark viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true" focusable="false"></svg>
        </section>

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

        <h2 class="stats__section" id="stats-traffic-title">{{ __('stats_traffic.section') }}</h2>
        <p class="stats__note">{{ __('stats_traffic.note') }}</p>

        <div class="stats-traffic" aria-labelledby="stats-traffic-title" data-stats-traffic>
            <div
                class="stats-meters"
                data-traffic-meters
                data-listens-label="{{ __('stats_traffic.listens') }}"
                data-radio-label="{{ __('stats_traffic.radio_short') }}"
                data-downloads-label="{{ __('stats_traffic.downloads') }}"
            ></div>

            <section class="stats-panel card" aria-labelledby="stats-top-plays-title">
                <div class="stats-panel__head">
                    <h3 id="stats-top-plays-title" class="stats-panel__title">{{ __('stats_traffic.top') }}</h3>
                    <span class="stats-panel__scope">{{ __('stats_traffic.scope_range') }}</span>
                </div>
                <p class="stats-panel__hint">{{ __('stats_traffic.top_hint') }}</p>
                <div class="sc-bars-host" data-traffic-top data-empty="{{ __('stats_traffic.empty_plays') }}"></div>
            </section>

            <section class="stats-panel card" aria-labelledby="stats-share-title">
                <div class="stats-panel__head">
                    <h3 id="stats-share-title" class="stats-panel__title">{{ __('stats_traffic.share') }}</h3>
                    <span class="stats-panel__scope">{{ __('stats_traffic.scope_range') }}</span>
                </div>
                <p class="stats-panel__hint">{{ __('stats_traffic.share_hint') }}</p>
                <div
                    class="sc-donut"
                    data-traffic-share
                    data-total-label="{{ __('stats_traffic.share_total') }}"
                    data-empty="{{ __('stats_traffic.empty_plays') }}"
                    role="img"
                    aria-label="{{ __('stats_traffic.share') }}"
                ></div>
                <ul class="sc-donut-legend" data-traffic-share-legend></ul>
            </section>

            <section class="stats-panel card stats-panel--wide" aria-labelledby="stats-listen-heat-title">
                <div class="stats-panel__head">
                    <h3 id="stats-listen-heat-title" class="stats-panel__title">{{ __('stats_traffic.heatmap') }}</h3>
                    <span class="stats-panel__scope">{{ __('stats_traffic.scope_range') }}</span>
                </div>
                <p class="stats-panel__hint">{{ __('stats_traffic.heatmap_hint') }}</p>
                <p class="stats-panel__summary" data-traffic-peak data-template="{{ __('stats_traffic.heatmap_peak') }}"></p>
                <div
                    class="sc-heat-host"
                    tabindex="0"
                    role="group"
                    aria-label="{{ __('stats_traffic.heatmap') }}"
                    data-traffic-heatmap
                    data-label="{{ __('stats_traffic.heatmap') }}"
                    data-cell-label="{{ __('stats_traffic.heatmap_cell') }}"
                    data-empty="{{ __('stats_traffic.empty_plays') }}"
                ></div>
            </section>
        </div>

        <h2 class="stats__section" id="stats-content-title">{{ __('stats_insights.ui.section') }}</h2>

        <div class="stats-content" aria-labelledby="stats-content-title" data-stats-content>
            @foreach (['top_songs', 'top_artists', 'top_commenters', 'funnel'] as $key)
                <section class="stats-panel card" aria-labelledby="stats-{{ $key }}-title">
                    <div class="stats-panel__head">
                        <h3 id="stats-{{ $key }}-title" class="stats-panel__title">{{ __('stats_insights.ui.'.$key) }}</h3>
                        <span class="stats-panel__scope">{{ __('stats_insights.ui.scope_range') }}</span>
                    </div>
                    <p class="stats-panel__hint">{{ __('stats_insights.ui.'.$key.'_hint') }}</p>
                    <div class="sc-bars-host" data-content-bars="{{ $key }}" data-empty="{{ __('stats_insights.ui.empty_range') }}"></div>
                </section>
            @endforeach

            <section class="stats-panel card stats-panel--wide" aria-labelledby="stats-growth-title">
                <div class="stats-panel__head">
                    <h3 id="stats-growth-title" class="stats-panel__title">{{ __('stats_insights.ui.growth') }}</h3>
                    <span class="stats-panel__scope">{{ __('stats_insights.ui.scope_range') }}</span>
                </div>
                <p class="stats-panel__hint">{{ __('stats_insights.ui.growth_hint') }}</p>
                <p class="stats-panel__summary" data-content-growth-summary data-template="{{ __('stats_insights.ui.growth_summary') }}"></p>
                <div class="sc-host" data-content-growth data-label="{{ __('stats_insights.ui.growth') }}" data-series-label="{{ __('stats_insights.ui.growth_series') }}"></div>
            </section>

            <section class="stats-panel card" aria-labelledby="stats-categories-title">
                <div class="stats-panel__head">
                    <h3 id="stats-categories-title" class="stats-panel__title">{{ __('stats_insights.ui.categories') }}</h3>
                    <span class="stats-panel__scope">{{ __('stats_insights.ui.scope_all') }}</span>
                </div>
                <p class="stats-panel__hint">{{ __('stats_insights.ui.categories_hint') }}</p>
                <div class="sc-bars-host" data-content-bars="categories" data-empty="{{ __('stats_insights.ui.empty') }}"></div>
                <p class="stats-panel__summary" data-content-uncategorized data-template="{{ __('stats_insights.ui.uncategorized') }}"></p>
            </section>

            <section class="stats-panel card" aria-labelledby="stats-quality-title">
                <div class="stats-panel__head">
                    <h3 id="stats-quality-title" class="stats-panel__title">{{ __('stats_insights.ui.quality') }}</h3>
                    <span class="stats-panel__scope">{{ __('stats_insights.ui.scope_all') }}</span>
                </div>
                <p class="stats-panel__hint">{{ __('stats_insights.ui.quality_hint') }}</p>
                <div
                    class="sc-bars-host"
                    data-content-bars="quality"
                    data-empty="{{ __('stats_insights.ui.empty') }}"
                    data-files-label="{{ __('stats_insights.ui.quality_files') }}"
                    data-average-label="{{ __('stats_insights.ui.quality_average') }}"
                ></div>
                <p class="stats-panel__summary" data-content-quality-total data-template="{{ __('stats_insights.ui.quality_total') }}"></p>
            </section>

            <section class="stats-panel card stats-panel--wide" aria-labelledby="stats-heatmap-title">
                <div class="stats-panel__head">
                    <h3 id="stats-heatmap-title" class="stats-panel__title">{{ __('stats_insights.ui.heatmap') }}</h3>
                    <span class="stats-panel__scope">{{ __('stats_insights.ui.scope_all') }}</span>
                </div>
                <p class="stats-panel__hint">{{ __('stats_insights.ui.heatmap_hint') }}</p>
                <p class="stats-panel__summary" data-content-peak data-template="{{ __('stats_insights.ui.heatmap_peak') }}"></p>
                <div
                    class="sc-heat-host" tabindex="0" role="group" aria-label="{{ __('stats_insights.ui.heatmap') }}"
                    data-content-heatmap
                    data-label="{{ __('stats_insights.ui.heatmap') }}"
                    data-cell-label="{{ __('stats_insights.ui.heatmap_cell') }}"
                    data-empty="{{ __('stats_insights.ui.empty') }}"
                ></div>
            </section>

            <section class="stats-panel card stats-panel--wide" aria-labelledby="stats-health-title">
                <div class="stats-panel__head">
                    <h3 id="stats-health-title" class="stats-panel__title">{{ __('stats_insights.ui.health') }}</h3>
                    <span class="stats-panel__scope">{{ __('stats_insights.ui.scope_all') }}</span>
                </div>
                <p class="stats-panel__hint">{{ __('stats_insights.ui.health_hint') }}</p>
                <ul
                    class="sc-health"
                    data-content-health
                    data-ok-label="{{ __('stats_insights.ui.health_ok') }}"
                    data-more-label="{{ __('stats_insights.ui.health_more') }}"
                ></ul>
            </section>
        </div>
    </div>
</x-layouts.admin>
