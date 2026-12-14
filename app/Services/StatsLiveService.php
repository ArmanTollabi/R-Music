<?php

namespace App\Services;

use App\Support\Persian;
use Illuminate\Support\Facades\DB;

/**
 * تصویر «همین حالا» برای پنل آمار: فقط امروز به وقت تهران.
 * هیچ کشی ندارد و هویت شنونده را برنمی‌گرداند.
 */
class StatsLiveService
{
    public function __construct(private readonly StatsService $stats) {}

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        $now = now(Persian::TIMEZONE);
        $day = $now->toDateString();
        $hour = (int) $now->format('G');

        $totals = DB::table('song_daily_stats')
            ->where('day', $day)
            ->selectRaw('COALESCE(SUM(plays), 0) as plays, COALESCE(SUM(radio_plays), 0) as radio_plays, COALESCE(SUM(downloads), 0) as downloads')
            ->first();

        $plays = (int) $totals->plays;
        $radio = (int) $totals->radio_plays;
        $downloads = (int) $totals->downloads;
        $listens = $plays + $radio;

        $hours = array_fill(0, 24, 0);

        foreach (DB::table('listen_hour_stats')->where('day', $day)->get(['hour', 'plays']) as $row) {
            $index = (int) $row->hour;

            if ($index >= 0 && $index <= 23) {
                $hours[$index] = (int) $row->plays;
            }
        }

        return [
            'day' => $day,
            'day_label' => Persian::date($now, 'j F'),
            'clock' => Persian::digits($now->format('H:i')),
            'hour' => $hour,
            'hour_label' => Persian::digits(sprintf('%02d:00', $hour)),
            'listens' => $listens,
            'listens_display' => $this->stats->number($listens),
            'radio_plays' => $radio,
            'radio_display' => $this->stats->number($radio),
            'downloads' => $downloads,
            'downloads_display' => $this->stats->number($downloads),
            'hour_plays' => $hours[$hour],
            'hour_display' => $this->stats->number($hours[$hour]),
            'hours' => $hours,
            'top' => $this->topToday($day),
            'empty' => $listens === 0 && $downloads === 0,
        ];
    }

    /**
     * @return array{title: string, href: string, display: string}|null
     */
    private function topToday(string $day): ?array
    {
        $row = DB::table('song_daily_stats')
            ->join('songs', 'songs.id', '=', 'song_daily_stats.song_id')
            ->where('song_daily_stats.day', $day)
            ->groupBy('songs.id', 'songs.title', 'songs.slug')
            ->havingRaw('SUM(song_daily_stats.plays + song_daily_stats.radio_plays) > 0')
            ->orderByDesc(DB::raw('SUM(song_daily_stats.plays + song_daily_stats.radio_plays)'))
            ->orderBy('songs.id')
            ->first([
                'songs.title',
                'songs.slug',
                DB::raw('SUM(song_daily_stats.plays + song_daily_stats.radio_plays) as total'),
            ]);

        if ($row === null) {
            return null;
        }

        return [
            'title' => $row->title,
            'href' => route('admin.songs.edit', $row->slug),
            'display' => $this->stats->number((int) $row->total),
        ];
    }
}
