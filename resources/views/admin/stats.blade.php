<x-layouts.admin :title="__('admin.stats.title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.stats.title') }}</h1>
    </div>

    <p class="admin-page__note">{{ __('admin.stats.window', ['days' => \App\Support\Persian::digits($windowDays)]) }}</p>

    <div class="metrics">
        <div class="metric card">
            <span class="metric__value" data-count-to="{{ $newUsers }}">{{ \App\Support\Persian::digits($newUsers) }}</span>
            <span class="metric__label">{{ __('admin.stats.new_users') }}</span>
        </div>
        <div class="metric card">
            <span class="metric__value" data-count-to="{{ $pendingComments }}">{{ \App\Support\Persian::digits($pendingComments) }}</span>
            <span class="metric__label">{{ __('admin.stats.pending_comments') }}</span>
        </div>
        <div class="metric card">
            <span class="metric__value" data-count-to="{{ $newSongs }}">{{ \App\Support\Persian::digits($newSongs) }}</span>
            <span class="metric__label">{{ __('admin.stats.new_songs') }}</span>
        </div>
    </div>

    <div class="metrics metrics--secondary">
        <div class="metric card">
            <span class="metric__value" data-count-to="{{ $totalUsers }}">{{ \App\Support\Persian::digits($totalUsers) }}</span>
            <span class="metric__label">{{ __('admin.stats.total_users') }}</span>
        </div>
        <div class="metric card">
            <span class="metric__value" data-count-to="{{ $totalSongs }}">{{ \App\Support\Persian::digits($totalSongs) }}</span>
            <span class="metric__label">{{ __('admin.stats.total_songs') }}</span>
        </div>
    </div>

    <div class="charts">
        <section class="chart-card card" aria-labelledby="activity-title">
            <h2 id="activity-title" class="chart-card__title">{{ __('admin.stats.activity_title', ['days' => \App\Support\Persian::digits($chartDays)]) }}</h2>
            <div class="chart-card__canvas">
                <canvas data-activity='@json($activityChart, JSON_HEX_APOS | JSON_HEX_AMP)' role="img" aria-label="{{ __('admin.stats.activity_title', ['days' => \App\Support\Persian::digits($chartDays)]) }}"></canvas>
            </div>
        </section>

        <section class="chart-card card" aria-labelledby="comments-title">
            <h2 id="comments-title" class="chart-card__title">{{ __('admin.stats.comments_title') }}</h2>
            <div class="chart-card__canvas">
                <canvas data-comments='@json($commentsChart, JSON_HEX_APOS | JSON_HEX_AMP)' role="img" aria-label="{{ __('admin.stats.comments_title') }}"></canvas>
            </div>
        </section>
    </div>
</x-layouts.admin>
