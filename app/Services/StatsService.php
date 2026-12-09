<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Support\Persian;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * داده‌ی صفحه‌ی آمار سایت (پنل مدیریت).
 *
 * - همه‌ی روزها به وقت تهران شمارش می‌شوند؛ مبنای ذخیره‌ی تاریخ‌ها config('app.timezone') است (UTC).
 * - هیچ عددی تصادفی یا کش‌شده نیست: هر بار مستقیم از پایگاه‌داده و با همین یک منطق شمرده می‌شود.
 * - بازه‌های تا ۹۰ روز روزانه و بازه‌ی یک‌ساله هفتگی (۷ روزه، از امروز به عقب) نمایش داده می‌شوند.
 * - «دوره‌ی قبل» همان‌قدر روز درست پیش از بازه‌ی فعلی است و درصد تغییر با آن سنجیده می‌شود.
 */
class StatsService
{
    public const RANGES = [7, 30, 90, 365];

    public const DEFAULT_RANGE = 30;

    /** بازه‌های بیشتر از این تعداد روز، هفتگی نمایش داده می‌شوند. */
    private const DAILY_LIMIT = 90;

    private const THOUSANDS = '٬';

    public static function normalizeRange(mixed $value): int
    {
        $days = is_numeric($value) ? (int) $value : 0;

        return in_array($days, self::RANGES, true) ? $days : self::DEFAULT_RANGE;
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(int $days): array
    {
        $days = self::normalizeRange($days);

        $today = now(Persian::TIMEZONE)->startOfDay()->toImmutable();
        $start = $today->subDays($days - 1);
        $prevStart = $start->subDays($days);
        $end = $today->addDay();

        $keys = $this->dayKeys($start, $days);
        $prevKeys = $this->dayKeys($prevStart, $days);

        $counts = [
            'users' => $this->dailyCounts(User::query(), 'created_at', $prevStart, $end),
            'songs' => $this->dailyCounts(Song::query()->published(), 'published_at', $prevStart, $end),
            'comments' => $this->dailyCounts(Comment::query(), 'created_at', $prevStart, $end),
            'likes' => $this->mergeCounts(
                $this->dailyCounts(DB::table('song_likes'), 'created_at', $prevStart, $end),
                $this->dailyCounts(DB::table('playlist_likes'), 'created_at', $prevStart, $end),
            ),
            'playlists' => $this->dailyCounts(Playlist::query(), 'created_at', $prevStart, $end),
        ];

        $daily = [];
        $previous = [];

        foreach ($counts as $key => $byDay) {
            $daily[$key] = array_map(fn (string $day) => $byDay[$day] ?? 0, $keys);
            $previous[$key] = array_map(fn (string $day) => $byDay[$day] ?? 0, $prevKeys);
        }

        $weekly = $days > self::DAILY_LIMIT;
        $groups = $this->groups($days, $weekly);

        $totals = [
            'users' => User::query()->count(),
            'songs' => Song::query()->published()->count(),
            'comments' => Comment::query()->count(),
            'likes' => DB::table('song_likes')->count() + DB::table('playlist_likes')->count(),
            'playlists' => Playlist::query()->count(),
        ];

        $kpis = [];

        foreach (['users', 'songs', 'comments', 'likes', 'playlists'] as $key) {
            $value = array_sum($daily[$key]);
            $before = array_sum($previous[$key]);

            $kpis[] = [
                'key' => $key,
                'label' => __('admin.stats.kpi.'.$key),
                'value' => $value,
                'display' => $this->number($value),
                'previous' => $before,
                'delta' => $this->delta($value, $before),
                'series' => $this->bucket($daily[$key], $groups),
                'total' => $totals[$key],
                'total_display' => $this->number($totals[$key]),
                'total_label' => __('admin.stats.total.'.$key),
            ];
        }

        $pending = Comment::query()->pending()->count();

        $kpis[] = [
            'key' => 'pending',
            'label' => __('admin.stats.kpi.pending'),
            'value' => $pending,
            'display' => $this->number($pending),
            'href' => route('admin.comments.index'),
            'cta' => __('admin.stats.review_comments'),
        ];

        $activity = [
            'labels' => $this->labels($start, $groups),
            'titles' => $this->titles($start, $groups),
            'datasets' => array_map(fn (string $key) => [
                'key' => $key,
                'label' => __('admin.stats.series.'.$key),
                'data' => $this->bucket($daily[$key], $groups),
                'total' => array_sum($daily[$key]),
                'total_display' => $this->number(array_sum($daily[$key])),
            ], ['users', 'songs', 'comments', 'likes']),
        ];

        return [
            'range' => [
                'days' => $days,
                'granularity' => $weekly ? 'week' : 'day',
                'label' => __('admin.stats.range_label', [
                    'from' => Persian::date($start, 'j F Y'),
                    'to' => Persian::date($today, 'j F Y'),
                ]),
                'options' => array_map(fn (int $option) => [
                    'days' => $option,
                    'label' => __('admin.stats.ranges.'.$option),
                ], self::RANGES),
            ],
            'kpis' => $kpis,
            'activity' => $activity,
            'comments' => $this->commentStatus(),
            'insights' => $this->insights($kpis, $daily, $keys, $pending),
            'updated' => __('admin.stats.updated', ['time' => Persian::digits(now(Persian::TIMEZONE)->format('H:i'))]),
        ];
    }

    /**
     * @return array{total: int, total_display: string, items: list<array<string, mixed>>}
     */
    public function commentStatus(): array
    {
        $approved = Comment::query()->approved()->count();
        $pending = Comment::query()->pending()->count();
        $total = $approved + $pending;

        $item = fn (string $key, int $value) => [
            'key' => $key,
            'label' => __('admin.stats.'.$key.'_comments'),
            'value' => $value,
            'display' => $this->number($value),
            'percent' => $total > 0 ? (int) round($value / $total * 100) : 0,
            'percent_display' => Persian::digits($total > 0 ? (int) round($value / $total * 100) : 0).'٪',
        ];

        return [
            'total' => $total,
            'total_display' => $this->number($total),
            'items' => [$item('approved', $approved), $item('pending', $pending)],
        ];
    }

    /**
     * شمارش روزانه‌ی ردیف‌ها بر پایه‌ی روز تهران.
     * فقط ستون زمان خوانده می‌شود و روز در PHP حساب می‌شود تا نتیجه به نوع پایگاه‌داده بستگی نداشته باشد.
     *
     * @return array<string, int> کلید: Y-m-d به وقت تهران
     */
    private function dailyCounts(EloquentBuilder|QueryBuilder $query, string $column, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $storage = config('app.timezone');
        $base = $query instanceof EloquentBuilder ? $query->toBase() : $query;

        $counts = [];

        foreach ($base
            ->where($column, '>=', $from->setTimezone($storage)->format('Y-m-d H:i:s'))
            ->where($column, '<', $to->setTimezone($storage)->format('Y-m-d H:i:s'))
            ->pluck($column) as $raw) {
            $day = Carbon::parse($raw, $storage)->setTimezone(Persian::TIMEZONE)->format('Y-m-d');
            $counts[$day] = ($counts[$day] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @param  array<string, int>  ...$maps
     * @return array<string, int>
     */
    private function mergeCounts(array ...$maps): array
    {
        $merged = [];

        foreach ($maps as $map) {
            foreach ($map as $day => $count) {
                $merged[$day] = ($merged[$day] ?? 0) + $count;
            }
        }

        return $merged;
    }

    /** @return list<string> */
    private function dayKeys(CarbonImmutable $start, int $days): array
    {
        $keys = [];

        for ($i = 0; $i < $days; $i++) {
            $keys[] = $start->addDays($i)->format('Y-m-d');
        }

        return $keys;
    }

    /**
     * گروه‌های نمایش: هر گروه [اندیس اول، اندیس آخر] از آرایه‌ی روزهاست.
     * روزانه: هر روز یک گروه. هفتگی: ۷ روزه از امروز به عقب (گروه اول می‌تواند کوتاه‌تر باشد).
     *
     * @return list<array{0: int, 1: int}>
     */
    private function groups(int $days, bool $weekly): array
    {
        if (! $weekly) {
            return array_map(fn (int $i) => [$i, $i], range(0, $days - 1));
        }

        $groups = [];

        for ($last = $days - 1; $last >= 0; $last -= 7) {
            $groups[] = [max(0, $last - 6), $last];
        }

        return array_reverse($groups);
    }

    /**
     * @param  list<int>  $daily
     * @param  list<array{0: int, 1: int}>  $groups
     * @return list<int>
     */
    private function bucket(array $daily, array $groups): array
    {
        return array_map(fn (array $g) => array_sum(array_slice($daily, $g[0], $g[1] - $g[0] + 1)), $groups);
    }

    /** @param  list<array{0: int, 1: int}>  $groups @return list<string> */
    private function labels(CarbonImmutable $start, array $groups): array
    {
        return array_map(fn (array $g) => Persian::date($start->addDays($g[0]), 'j F'), $groups);
    }

    /** @param  list<array{0: int, 1: int}>  $groups @return list<string> */
    private function titles(CarbonImmutable $start, array $groups): array
    {
        return array_map(function (array $g) use ($start) {
            $first = Persian::date($start->addDays($g[0]), 'j F Y');

            return $g[0] === $g[1] ? $first : $first.' – '.Persian::date($start->addDays($g[1]), 'j F Y');
        }, $groups);
    }

    /**
     * درصد تغییر نسبت به دوره‌ی قبل.
     *
     * @return array{direction: string, display: string, label: string, percent: int|null}
     */
    private function delta(int $current, int $previous): array
    {
        if ($current === 0 && $previous === 0) {
            return ['direction' => 'flat', 'display' => '—', 'label' => __('admin.stats.delta.none'), 'percent' => null];
        }

        if ($previous === 0) {
            return ['direction' => 'up', 'display' => __('admin.stats.delta.new'), 'label' => __('admin.stats.delta.new_label'), 'percent' => null];
        }

        $percent = (int) round(($current - $previous) / $previous * 100);
        $direction = $percent > 0 ? 'up' : ($percent < 0 ? 'down' : 'flat');
        $digits = Persian::digits(abs($percent)).'٪';
        $sign = $percent > 0 ? '+' : ($percent < 0 ? '−' : '');

        return [
            'direction' => $direction,
            'display' => $sign.$digits,
            'label' => __('admin.stats.delta.'.$direction, ['value' => $digits]),
            'percent' => $percent,
        ];
    }

    /**
     * جمله‌های کوتاه از روی خود عددها.
     *
     * @param  list<array<string, mixed>>  $kpis
     * @param  array<string, list<int>>  $daily
     * @param  list<string>  $keys
     * @return list<array{key: string, text: string, href?: string}>
     */
    private function insights(array $kpis, array $daily, array $keys, int $pending): array
    {
        $insights = [];

        $moves = array_filter(
            array_filter($kpis, fn (array $k) => isset($k['delta']) && $k['delta']['percent'] !== null && $k['previous'] > 0),
            fn (array $k) => $k['delta']['percent'] !== 0,
        );

        usort($moves, fn (array $a, array $b) => $b['delta']['percent'] <=> $a['delta']['percent']);

        $best = $moves[0] ?? null;
        $worst = $moves !== [] ? $moves[count($moves) - 1] : null;

        if ($best && $best['delta']['percent'] > 0) {
            $insights[] = ['key' => 'growth', 'text' => __('admin.stats.insight.growth', [
                'label' => $best['label'],
                'percent' => Persian::digits($best['delta']['percent']).'٪',
            ])];
        }

        if ($worst && $worst !== $best && $worst['delta']['percent'] < 0) {
            $insights[] = ['key' => 'drop', 'text' => __('admin.stats.insight.drop', [
                'label' => $worst['label'],
                'percent' => Persian::digits(abs($worst['delta']['percent'])).'٪',
            ])];
        }

        $perDay = [];

        foreach (['users', 'songs', 'comments', 'likes'] as $key) {
            foreach ($daily[$key] as $i => $count) {
                $perDay[$i] = ($perDay[$i] ?? 0) + $count;
            }
        }

        $peak = $perDay === [] ? 0 : max($perDay);

        if ($peak > 0) {
            $index = array_search($peak, $perDay, true);
            $insights[] = ['key' => 'busiest', 'text' => __('admin.stats.insight.busiest', [
                'date' => Persian::date(Carbon::parse($keys[$index], Persian::TIMEZONE), 'j F'),
                'count' => $this->number($peak),
            ])];
        } else {
            $insights[] = ['key' => 'empty', 'text' => __('admin.stats.insight.empty')];
        }

        if ($pending > 0) {
            $insights[] = [
                'key' => 'pending',
                'text' => __('admin.stats.insight.pending', ['count' => $this->number($pending)]),
                'href' => route('admin.comments.index'),
            ];
        }

        return $insights;
    }

    private function number(int $value): string
    {
        return Persian::digits(str_replace(',', self::THOUSANDS, number_format($value)));
    }
}
