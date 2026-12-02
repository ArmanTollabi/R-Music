<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Song;
use App\Models\User;
use App\Support\Persian;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * داده‌ی نمودارهای آمار سایت. روزها به وقت تهران شمارش می‌شوند.
 */
class StatsService
{
    /**
     * @return array{labels: list<string>, datasets: list<array{key: string, label: string, data: list<int>}>}
     */
    public function activity(int $days): array
    {
        $start = now(Persian::TIMEZONE)->subDays($days - 1)->startOfDay();

        $keys = [];
        $labels = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $keys[] = $day->format('Y-m-d');
            $labels[] = Persian::date($day, 'j F');
        }

        $series = [
            'users' => [__('admin.stats.new_users'), $this->countByDay(User::query(), 'created_at', $start)],
            'songs' => [__('admin.stats.new_songs'), $this->countByDay(Song::query()->published(), 'published_at', $start)],
            'comments' => [__('admin.stats.new_comments'), $this->countByDay(Comment::query(), 'created_at', $start)],
        ];

        $datasets = [];

        foreach ($series as $key => [$label, $counts]) {
            $datasets[] = [
                'key' => $key,
                'label' => $label,
                'data' => array_map(fn (string $day) => $counts[$day] ?? 0, $keys),
            ];
        }

        return ['labels' => $labels, 'datasets' => $datasets];
    }

    /**
     * @return array{labels: list<string>, data: list<int>}
     */
    public function commentStatus(): array
    {
        return [
            'labels' => [__('admin.stats.approved_comments'), __('admin.stats.pending_comments')],
            'data' => [
                Comment::query()->approved()->count(),
                Comment::query()->pending()->count(),
            ],
        ];
    }

    /** @return array<string, int> کلید: تاریخ Y-m-d به وقت تهران */
    private function countByDay(Builder $query, string $column, CarbonInterface $start): array
    {
        return $query
            ->where($column, '>=', $start->copy()->utc())
            ->pluck($column)
            ->countBy(fn ($date) => Carbon::parse($date)->setTimezone(Persian::TIMEZONE)->format('Y-m-d'))
            ->all();
    }
}
