<?php

namespace App\Services;

use App\Enums\AudioQuality;
use App\Enums\CommentStatus;
use App\Models\Song;
use App\Support\Persian;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * بینش محتوا و مشارکت برای صفحه‌ی آمار: برترین‌ها، توزیع دسته‌ها، رشد کتابخانه، هیت‌مپ انتشار، حجم فایل‌ها و سلامت کتابخانه.
 *
 * مثل StatsService هیچ عددی کش یا تصادفی نیست و روزها به وقت تهران شمرده می‌شوند.
 * بخش‌های «در بازه» (برترین‌ها، رشد، قیف کامنت) با بازه‌ی انتخابی عوض می‌شوند؛ بقیه کل کتابخانه را نشان می‌دهند.
 */
class StatsContentService
{
    private const TOP = 8;

    private const HEALTH_PREVIEW = 5;

    public function __construct(private readonly StatsService $stats) {}

    /**
     * @return array<string, mixed>
     */
    public function content(int $days): array
    {
        $days = StatsService::normalizeRange($days);

        $today = now(Persian::TIMEZONE)->startOfDay()->toImmutable();
        $start = $today->subDays($days - 1);
        $end = $today->addDay();

        return [
            'range' => ['days' => $days],
            'top_songs' => $this->topSongs($start, $end),
            'top_artists' => $this->topArtists($start, $end),
            'top_commenters' => $this->topCommenters($start, $end),
            'funnel' => $this->funnel($start, $end),
            'growth' => $this->growth($days, $start, $end),
            'categories' => $this->categories(),
            'heatmap' => $this->heatmap(),
            'quality' => $this->quality(),
            'health' => $this->health(),
        ];
    }

    /** @return array{items: list<array<string, mixed>>} */
    private function topSongs(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = DB::table('song_likes')
            ->join('songs', 'songs.id', '=', 'song_likes.song_id')
            ->where('song_likes.created_at', '>=', $this->storage($start))
            ->where('song_likes.created_at', '<', $this->storage($end))
            ->groupBy('songs.id', 'songs.title')
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->orderBy('songs.id')
            ->limit(self::TOP)
            ->get(['songs.id', 'songs.title', DB::raw('COUNT(*) as total')]);

        $artists = $rows->isEmpty() ? collect() : DB::table('artist_song')
            ->join('artists', 'artists.id', '=', 'artist_song.artist_id')
            ->whereIn('artist_song.song_id', $rows->pluck('id'))
            ->orderBy('artist_song.position')
            ->orderBy('artists.id')
            ->get(['artist_song.song_id', 'artists.name'])
            ->groupBy('song_id')
            ->map(fn ($group) => $group->pluck('name')->implode('، '));

        return ['items' => $this->bars($rows, fn ($row) => [
            'id' => (int) $row->id,
            'title' => $row->title,
            'subtitle' => $artists[$row->id] ?? '',
            'href' => route('admin.songs.edit', $row->id),
        ])];
    }

    /** @return array{items: list<array<string, mixed>>} */
    private function topArtists(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = DB::table('song_likes')
            ->join('artist_song', 'artist_song.song_id', '=', 'song_likes.song_id')
            ->join('artists', 'artists.id', '=', 'artist_song.artist_id')
            ->where('song_likes.created_at', '>=', $this->storage($start))
            ->where('song_likes.created_at', '<', $this->storage($end))
            ->groupBy('artists.id', 'artists.name')
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->orderBy('artists.id')
            ->limit(self::TOP)
            ->get(['artists.id', 'artists.name', DB::raw('COUNT(*) as total')]);

        return ['items' => $this->bars($rows, fn ($row) => [
            'id' => (int) $row->id,
            'title' => $row->name,
            'subtitle' => '',
            'href' => route('admin.artists.edit', $row->id),
        ])];
    }

    /** @return array{items: list<array<string, mixed>>} */
    private function topCommenters(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = DB::table('comments')
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->where('comments.status', CommentStatus::Approved->value)
            ->where('comments.created_at', '>=', $this->storage($start))
            ->where('comments.created_at', '<', $this->storage($end))
            ->groupBy('users.id', 'users.name')
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->orderBy('users.id')
            ->limit(self::TOP)
            ->get(['users.id', 'users.name', DB::raw('COUNT(*) as total')]);

        return ['items' => $this->bars($rows, fn ($row) => [
            'id' => (int) $row->id,
            'title' => $row->name,
            'subtitle' => '',
            'href' => null,
        ])];
    }

    /**
     * مسیر کامنت‌ها در بازه: ثبت‌شده ← تأییدشده ← پاسخ‌ها؛ درصدها نسبت به کل ثبت‌شده‌هاست.
     *
     * @return array{total: int, total_display: string, items: list<array<string, mixed>>}
     */
    private function funnel(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $base = fn () => DB::table('comments')
            ->where('created_at', '>=', $this->storage($start))
            ->where('created_at', '<', $this->storage($end));

        $total = $base()->count();

        $values = [
            'submitted' => $total,
            'approved' => $base()->where('status', CommentStatus::Approved->value)->count(),
            'pending' => $base()->where('status', CommentStatus::Pending->value)->count(),
            'replies' => $base()->whereNotNull('parent_id')->count(),
        ];

        $items = [];

        foreach ($values as $key => $value) {
            $percent = $total > 0 ? (int) round($value / $total * 100) : 0;

            $items[] = [
                'key' => $key,
                'label' => __('stats_insights.funnel.'.$key),
                'value' => $value,
                'display' => $this->stats->number($value),
                'percent' => $percent,
                'percent_display' => Persian::digits($percent).'٪',
            ];
        }

        return ['total' => $total, 'total_display' => $this->stats->number($total), 'items' => $items];
    }

    /**
     * تعداد تجمعی آهنگ‌های منتشرشده در طول بازه (پایه: آنچه پیش از شروع بازه منتشر شده بود).
     *
     * @return array<string, mixed>
     */
    private function growth(int $days, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $before = Song::query()->published()->where('published_at', '<', $this->storage($start))->count();

        $byDay = $this->stats->dailyCounts(Song::query()->published(), 'published_at', $start, $end);

        $keys = $this->stats->dayKeys($start, $days);
        $daily = array_map(fn (string $day) => $byDay[$day] ?? 0, $keys);

        $groups = $this->stats->groups($days, $days > 90);

        $running = $before;
        $data = [];

        foreach ($groups as [$first, $last]) {
            $running += array_sum(array_slice($daily, $first, $last - $first + 1));
            $data[] = $running;
        }

        $added = array_sum($daily);

        return [
            'labels' => $this->stats->labels($start, $groups),
            'titles' => $this->stats->titles($start, $groups),
            'data' => $data,
            'start' => $before,
            'start_display' => $this->stats->number($before),
            'end' => $running,
            'end_display' => $this->stats->number($running),
            'added' => $added,
            'added_display' => $this->stats->number($added),
        ];
    }

    /**
     * سهم هر دسته از آهنگ‌های منتشرشده. یک آهنگ می‌تواند در چند دسته باشد، پس مجموع سهم‌ها ممکن است از ۱۰۰٪ بیشتر شود.
     *
     * @return array<string, mixed>
     */
    private function categories(): array
    {
        $published = Song::query()->published()->count();

        $rows = DB::table('category_song')
            ->join('songs', 'songs.id', '=', 'category_song.song_id')
            ->join('categories', 'categories.id', '=', 'category_song.category_id')
            ->whereNotNull('songs.published_at')
            ->where('songs.published_at', '<=', now()->format('Y-m-d H:i:s'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->orderBy('categories.id')
            ->limit(self::TOP)
            ->get(['categories.id', 'categories.name', DB::raw('COUNT(*) as total')]);

        $uncategorized = Song::query()->published()->whereDoesntHave('categories')->count();

        return [
            'total' => $published,
            'total_display' => $this->stats->number($published),
            'items' => $this->bars($rows, fn ($row) => [
                'id' => (int) $row->id,
                'title' => $row->name,
                'subtitle' => '',
                'href' => route('admin.categories.edit', $row->id),
            ], $published),
            'uncategorized' => $uncategorized,
            'uncategorized_display' => $this->stats->number($uncategorized),
        ];
    }

    /**
     * هیت‌مپ انتشار: روز هفته (شنبه تا جمعه) × ساعت، به وقت تهران.
     *
     * @return array<string, mixed>
     */
    private function heatmap(): array
    {
        $storage = config('app.timezone');
        $cells = array_fill(0, 7, array_fill(0, 24, 0));

        foreach (Song::query()->published()->toBase()->pluck('published_at') as $raw) {
            $local = Carbon::parse($raw, $storage)->setTimezone(Persian::TIMEZONE);
            $cells[($local->dayOfWeek + 1) % 7][$local->hour]++;
        }

        $max = 0;
        $peak = null;
        $total = 0;

        foreach ($cells as $weekday => $hours) {
            foreach ($hours as $hour => $value) {
                $total += $value;

                if ($value > $max) {
                    $max = $value;
                    $peak = ['weekday' => $weekday, 'hour' => $hour];
                }
            }
        }

        $weekdays = array_map(fn (int $i) => __('stats_insights.weekdays.'.$i), range(0, 6));

        return [
            'cells' => $cells,
            'max' => $max,
            'total' => $total,
            'weekdays' => $weekdays,
            'peak' => $peak === null ? null : $peak + [
                'weekday_label' => $weekdays[$peak['weekday']],
                'hour_display' => Persian::digits(sprintf('%02d', $peak['hour'])).':۰۰',
                'value' => $max,
                'display' => $this->stats->number($max),
            ],
        ];
    }

    /**
     * تعداد و حجم فایل‌های صوتی به تفکیک کیفیت.
     *
     * @return array{items: list<array<string, mixed>>, total_size_display: string}
     */
    private function quality(): array
    {
        $rows = DB::table('song_files')
            ->groupBy('quality')
            ->get(['quality', DB::raw('COUNT(*) as files'), DB::raw('COALESCE(SUM(size_bytes), 0) as bytes'), DB::raw('SUM(CASE WHEN size_bytes IS NULL THEN 1 ELSE 0 END) as missing')])
            ->keyBy('quality');

        $items = [];
        $all = 0;

        foreach (AudioQuality::cases() as $quality) {
            $row = $rows->get($quality->value);
            $files = (int) ($row->files ?? 0);
            $bytes = (int) ($row->bytes ?? 0);
            $all += $bytes;

            $items[] = [
                'key' => (string) $quality->value,
                'label' => __('stats_insights.quality.label', ['value' => $quality->label()]),
                'files' => $files,
                'files_display' => $this->stats->number($files),
                'bytes' => $bytes,
                'size_display' => $this->size($bytes),
                'average_display' => $files - (int) ($row->missing ?? 0) > 0
                    ? $this->size((int) round($bytes / ($files - (int) $row->missing)))
                    : '—',
            ];
        }

        $max = max(1, ...array_column($items, 'bytes'));

        foreach ($items as &$item) {
            $item['percent'] = (int) round($item['bytes'] / $max * 100);
        }
        unset($item);

        return ['items' => $items, 'total_size_display' => $this->size($all)];
    }

    /**
     * آهنگ‌های منتشرشده‌ای که چیزی کم دارند، با لینک ویرایش.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    private function health(): array
    {
        $published = fn () => Song::query()->published();

        $checks = [
            'no_cover' => fn () => $published()->where(fn ($q) => $q->whereNull('cover_path')->orWhere('cover_path', '')),
            'no_lyrics' => fn () => $published()->where(fn ($q) => $q->whereNull('lyrics')->orWhere('lyrics', '')),
            'no_audio' => fn () => $published()->whereDoesntHave('files'),
            'no_hq' => fn () => $published()->whereHas('files')->whereDoesntHave('files', fn ($q) => $q->where('quality', AudioQuality::Kbps320->value)),
        ];

        $items = [];
        $problems = 0;

        foreach ($checks as $key => $query) {
            $count = $query()->count();
            $problems += $count;

            $songs = $query()
                ->orderByDesc('id')
                ->limit(self::HEALTH_PREVIEW)
                ->get(['id', 'title'])
                ->map(fn ($song) => ['id' => $song->id, 'title' => $song->title, 'href' => route('admin.songs.edit', $song->id)])
                ->all();

            $items[] = [
                'key' => $key,
                'label' => __('stats_insights.health.'.$key),
                'count' => $count,
                'count_display' => $this->stats->number($count),
                'songs' => $songs,
                'more' => max(0, $count - count($songs)),
                'more_display' => $this->stats->number(max(0, $count - count($songs))),
            ];
        }

        return ['items' => $items, 'total' => $problems, 'total_display' => $this->stats->number($problems)];
    }

    /**
     * ردیف‌های «عنوان + عدد» را به آیتم‌های نمودار میله‌ای تبدیل می‌کند؛ درصد میله نسبت به بزرگ‌ترین مقدار (یا $of) است.
     *
     * @param  \Illuminate\Support\Collection<int, object>  $rows
     * @return list<array<string, mixed>>
     */
    private function bars($rows, callable $describe, ?int $of = null): array
    {
        $max = $of ?? (int) ($rows->max('total') ?? 0);

        return $rows->map(function ($row) use ($describe, $max) {
            $value = (int) $row->total;

            return $describe($row) + [
                'value' => $value,
                'display' => $this->stats->number($value),
                'percent' => $max > 0 ? (int) min(100, round($value / $max * 100)) : 0,
            ];
        })->values()->all();
    }

    private function storage(CarbonImmutable|Carbon $moment): string
    {
        return $moment->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }

    private function size(int $bytes): string
    {
        if ($bytes <= 0) {
            return '—';
        }

        [$value, $unit] = $bytes >= 1024 ** 3
            ? [$bytes / 1024 ** 3, __('stats_insights.quality.gb')]
            : [$bytes / 1024 ** 2, __('stats_insights.quality.mb')];

        return Persian::digits(str_replace('.', '٫', number_format($value, 1))).' '.$unit;
    }
}
