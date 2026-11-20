<x-layouts.admin :title="__('admin.stats.title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.stats.title') }}</h1>
    </div>

    <p class="admin-page__note">{{ __('admin.stats.window', ['days' => \App\Support\Persian::digits($windowDays)]) }}</p>

    <div class="metrics">
        <div class="metric card">
            <span class="metric__value">{{ \App\Support\Persian::digits($newUsers) }}</span>
            <span class="metric__label">{{ __('admin.stats.new_users') }}</span>
        </div>
        <div class="metric card">
            <span class="metric__value">{{ \App\Support\Persian::digits($pendingComments) }}</span>
            <span class="metric__label">{{ __('admin.stats.pending_comments') }}</span>
        </div>
        <div class="metric card">
            <span class="metric__value">{{ \App\Support\Persian::digits($newSongs) }}</span>
            <span class="metric__label">{{ __('admin.stats.new_songs') }}</span>
        </div>
    </div>

    <div class="metrics metrics--secondary">
        <div class="metric card">
            <span class="metric__value">{{ \App\Support\Persian::digits($totalUsers) }}</span>
            <span class="metric__label">{{ __('admin.stats.total_users') }}</span>
        </div>
        <div class="metric card">
            <span class="metric__value">{{ \App\Support\Persian::digits($totalSongs) }}</span>
            <span class="metric__label">{{ __('admin.stats.total_songs') }}</span>
        </div>
    </div>
</x-layouts.admin>
