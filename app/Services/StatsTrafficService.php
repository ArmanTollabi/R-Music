<?php

namespace App\Services;

use App\Support\Persian;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * آمار شنیدن و دانلود برای پنل. عددها فقط جمع شمارنده‌های روزانه است؛ چیزی اینجا کش یا تصادفی نمی‌شود.
 * روز و ساعت همان مقدار ذخیره‌شده به وقت تهران است.
 */
class StatsTrafficService
{
    private const TOP = 8;

    public function __construct(private readonly StatsService $stats) {}

    /**
     * @return array<string, mixed>
     */
    public function forRange(int $days): array
    {
        $days = StatsService::normalizeRange($days);

        $today = now(Persian::TIMEZONE)->startOfDay()->toImmutable();
        $start = $today->subDays($days - 1);
        $from = $start->toDateString();
        $to = $today->toDateString();

        $totals = DB::table('song_daily_stats')
            ->where('day', '>=', $from)
            ->where('day', '<=', $to)
            ->selectRaw('COALESCE(SUM(plays), 0) as plays, COALESCE(SUM(radio_plays), 0) as radio_plays, COALESCE(SUM(downloads), 0) as downloads')
            ->first();

        $plays = (int) $totals->plays;
        $radio = (int) $totals->radio_plays;
        $downloads = (int) $totals->downloads;
        $listens = $plays + $radio;

        return [
            'range' => ['days' => $days],
            'plays' => $plays,
            'plays_display' => $this->stats->number($plays),
            'radio_plays' => $radio,
            'radio_display' => $this->stats->number($radio),
            'listens' => $listens,
            'listens_display' => $this->stats->number($listens),
            'downloads' => $downloads,
            'downloads_display' => $this->stats->number($downloads),
            'share' => $this->share($plays, $radio, $listens),
            'top_songs' => $this->topSongs($from, $to),
            'heatmap' => $this->heatmap($from, $to),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function share(int $plays, int $radio, int $total): array
    {
        $radioPercent = $total > 0 ? (int) round($radio / $total * 100) : 0;
        $playPercent = $total > 0 ? 100 - $radioPercent : 0;

        $item = function (string $key, string $label, int $value, int $percent): array {
            return [
                'key' => $key,
                'label' => $label,
                'value' => $value,
                'display' => $this->stats->number($value),
                'percent' => $percent,
                'percent_display' => Persian::digits($percent).'٪',
            ];
        };

        return [
            'total' => $total,
            'total_display' => $this->stats->number($total),
            'items' => [
                $item('play', __('stats_traffic.normal'), $plays, $playPercent),
                $item('radio', __('stats_traffic.radio'), $radio, $radioPercent),
            ],
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>}
     */
    private function topSongs(string $from, string $to): array
    {
        $rows = DB::table('song_daily_stats')
            ->join('songs', 'songs.id', '=', 'song_daily_stats.song_id')
            ->where('song_daily_stats.day', '>=', $from)
            ->where('song_daily_stats.day', '<=', $to)
            ->groupBy('songs.id', 'songs.title', 'songs.slug')
            ->havingRaw('SUM(song_daily_stats.plays + song_daily_stats.radio_plays) > 0')
            ->orderByDesc(DB::raw('SUM(song_daily_stats.plays + song_daily_stats.radio_plays)'))
            ->orderBy('songs.id')
            ->limit(self::TOP)
            ->get([
                'songs.id',
                'songs.title',
                'songs.slug',
                DB::raw('SUM(song_daily_stats.plays) as plays'),
                DB::raw('SUM(song_daily_stats.radio_plays) as radio_plays'),
                DB::raw('SUM(song_daily_stats.downloads) as downloads'),
                DB::raw('SUM(song_daily_stats.plays + song_daily_stats.radio_plays) as total'),
            ]);

        $artists = $rows->isEmpty() ? collect() : DB::table('artist_song')
            ->join('artists', 'artists.id', '=', 'artist_song.artist_id')
            ->whereIn('artist_song.song_id', $rows->pluck('id'))
            ->orderBy('artist_song.position')
            ->orderBy('artists.id')
            ->get(['artist_song.song_id', 'artists.name'])
            ->groupBy('song_id')
            ->map(fn ($group) => $group->pluck('name')->implode('، '));

        $max = (int) ($rows->max('total') ?? 0);

        $items = $rows->map(function ($row) use ($artists, $max) {
            $plays = (int) $row->plays;
            $radio = (int) $row->radio_plays;
            $downloads = (int) $row->downloads;
            $total = (int) $row->total;
            $names = $artists[$row->id] ?? '';
            $breakdown = __('stats_traffic.breakdown', [
                'plays' => $this->stats->number($plays),
                'radio' => $this->stats->number($radio),
                'downloads' => $this->stats->number($downloads),
            ]);

            return [
                'id' => (int) $row->id,
                'title' => $row->title,
                'subtitle' => $names !== '' ? $names : $breakdown,
                'extra' => $names !== '' ? $breakdown : '',
                'href' => route('admin.songs.edit', $row->slug),
                'plays' => $plays,
                'radio_plays' => $radio,
                'downloads' => $downloads,
                'value' => $total,
                'display' => $this->stats->number($total),
                'percent' => $max > 0 ? (int) min(100, round($total / $max * 100)) : 0,
            ];
        })->values()->all();

        return ['items' => $items];
    }

    /**
     * هیت‌مپ شنیدن در بازه‌ی انتخابی: شنبه تا جمعه × ساعت، به وقت تهران.
     *
     * @return array<string, mixed>
     */
    private function heatmap(string $from, string $to): array
    {
        $cells = array_fill(0, 7, array_fill(0, 24, 0));

        $rows = DB::table('listen_hour_stats')
            ->where('day', '>=', $from)
            ->where('day', '<=', $to)
            ->get(['day', 'hour', 'plays']);

        foreach ($rows as $row) {
            $day = Carbon::parse((string) $row->day, Persian::TIMEZONE);
            $weekday = ($day->dayOfWeek + 1) % 7;
            $hour = (int) $row->hour;

            if ($hour < 0 || $hour > 23) {
                continue;
            }

            $cells[$weekday][$hour] += (int) $row->plays;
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
}
