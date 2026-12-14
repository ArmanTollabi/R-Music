<?php

namespace App\Support\Perf;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * وزن و ابعاد تصویرهای آپلودشده (کاور آهنگ/آلبوم/پلی‌لیست/دسته و عکس خواننده) از روی نمونه‌ی تصادفی.
 * فقط می‌خواند.
 */
class ImageAudit
{
    /** جدول ← ستون مسیر تصویر. */
    public const COLUMNS = [
        'songs' => 'cover_path',
        'albums' => 'cover_path',
        'playlists' => 'cover_path',
        'categories' => 'cover_path',
        'artists' => 'photo_path',
    ];

    /** فایل بزرگ‌تر از این (کیلوبایت) برای کارت و فهرست سنگین است. */
    public const HEAVY_KB = 100;

    /** عرض بزرگ‌تر از این (پیکسل) برای نمایش‌های کوچک بی‌دلیل است. */
    public const WIDE_PX = 400;

    public function __construct(private readonly int $sample = 300)
    {
    }

    /**
     * @return array<string, array{total: int, sampled: int, missing: int, avg_kb: float, max_kb: float, avg_px: int, heavy_pct: int, wide_pct: int}>
     */
    public function report(): array
    {
        $disk = Storage::disk('public');
        $report = [];

        foreach (self::COLUMNS as $table => $column) {
            $total = (int) DB::table($table)->whereNotNull($column)->count();

            if ($total === 0) {
                continue;
            }

            $paths = DB::table($table)->whereNotNull($column)->inRandomOrder()->limit($this->sample)->pluck($column);

            $sizes = [];
            $widths = [];
            $missing = 0;

            foreach ($paths as $path) {
                if (! $disk->exists($path)) {
                    $missing++;

                    continue;
                }

                $sizes[] = $disk->size($path) / 1024;
                $info = @getimagesize($disk->path($path));

                if ($info !== false) {
                    $widths[] = $info[0];
                }
            }

            $count = count($sizes);

            $report[$table] = [
                'total' => $total,
                'sampled' => $paths->count(),
                'missing' => $missing,
                'avg_kb' => $count ? round(array_sum($sizes) / $count, 1) : 0.0,
                'max_kb' => $count ? round(max($sizes), 1) : 0.0,
                'avg_px' => $widths ? (int) round(array_sum($widths) / count($widths)) : 0,
                'heavy_pct' => $count ? (int) round(100 * count(array_filter($sizes, fn (float $kb): bool => $kb > self::HEAVY_KB)) / $count) : 0,
                'wide_pct' => $widths ? (int) round(100 * count(array_filter($widths, fn (int $px): bool => $px > self::WIDE_PX)) / count($widths)) : 0,
            ];
        }

        return $report;
    }
}
