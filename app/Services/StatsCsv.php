<?php

namespace App\Services;

/**
 * خروجی CSV همان عددهای صفحهٔ آمار. کش نمی‌شود و دادهٔ شخصی ندارد.
 */
class StatsCsv
{
    public function __construct(private readonly StatsService $stats) {}

    /**
     * @param  array<string, mixed>  $stats
     */
    public function render(array $stats): string
    {
        $rows = [[
            __('stats_export.column.section'),
            __('stats_export.column.title'),
            __('stats_export.column.value'),
        ]];

        $rows[] = [__('stats_export.section.range'), $stats['range']['label'], (string) $stats['range']['days']];

        foreach ($stats['kpis'] as $kpi) {
            $rows[] = [__('stats_export.section.kpi'), $kpi['label'], $kpi['display']];
        }

        $titles = $stats['activity']['titles'];

        foreach ($stats['activity']['datasets'] as $dataset) {
            foreach ($dataset['data'] as $index => $value) {
                $rows[] = [
                    __('stats_export.section.activity'),
                    $titles[$index].' — '.$dataset['label'],
                    $this->stats->number((int) $value),
                ];
            }
        }

        foreach ($stats['comments']['items'] as $item) {
            $rows[] = [__('stats_export.section.comments'), $item['label'], $item['display']];
        }

        $traffic = $stats['traffic'];
        $rows[] = [__('stats_export.section.traffic'), __('stats_traffic.listens'), $traffic['listens_display']];
        $rows[] = [__('stats_export.section.traffic'), __('stats_traffic.radio'), $traffic['radio_display']];
        $rows[] = [__('stats_export.section.traffic'), __('stats_traffic.downloads'), $traffic['downloads_display']];

        foreach ($traffic['top_songs']['items'] as $song) {
            $rows[] = [__('stats_export.section.song'), $song['title'], $song['display']];
        }

        foreach ($stats['content']['top_songs']['items'] as $song) {
            $rows[] = [__('stats_export.section.likes'), $song['title'], $song['display']];
        }

        foreach ($stats['content']['top_artists']['items'] as $artist) {
            $rows[] = [__('stats_export.section.artist'), $artist['title'], $artist['display']];
        }

        foreach ($stats['content']['health']['items'] as $item) {
            $rows[] = [__('stats_export.section.health'), $item['label'], $item['count_display']];
        }

        $live = $stats['live'];
        $rows[] = [__('stats_export.section.live'), __('stats_live.listens'), $live['listens_display']];
        $rows[] = [__('stats_export.section.live'), __('stats_live.downloads'), $live['downloads_display']];

        $lines = array_map(function (array $row): string {
            return implode(',', array_map($this->cell(...), $row));
        }, $rows);

        return "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n";
    }

    private function cell(string|int $value): string
    {
        $text = (string) $value;

        if (preg_match('/^[=+\-@]/u', $text) === 1) {
            $text = "'".$text;
        }

        return '"'.str_replace('"', '""', $text).'"';
    }
}
