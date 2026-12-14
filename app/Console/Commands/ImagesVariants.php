<?php

namespace App\Console\Commands;

use App\Services\ImageVariants;
use App\Support\Perf\ImageAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImagesVariants extends Command
{
    protected $signature = 'images:variants {--force : نسخه‌ها را حتی اگر هستند دوباره بساز}';

    protected $description = 'نسخه‌های کوچک WebP را برای کاور و عکس‌های فعلی می‌سازد (تصویرهای جدید خودکار ساخته می‌شوند).';

    public function handle(ImageVariants $variants): int
    {
        if (! ImageVariants::supported()) {
            $this->components->error('افزونه‌ی GD با پشتیبانی WebP لازم است (php -m | findstr gd).');

            return self::FAILURE;
        }

        $disk = Storage::disk(ImageVariants::DISK);
        $rows = [];
        $totals = ['done' => 0, 'skipped' => 0, 'missing' => 0, 'failed' => 0];

        foreach (ImageAudit::COLUMNS as $table => $column) {
            $count = ['done' => 0, 'skipped' => 0, 'missing' => 0, 'failed' => 0];

            DB::table($table)->whereNotNull($column)->orderBy('id')->select(['id', $column])->chunkById(100, function ($chunk) use ($column, $disk, $variants, &$count) {
                foreach ($chunk as $row) {
                    $path = (string) $row->{$column};

                    if (! $disk->exists($path)) {
                        $count['missing']++;
                    } elseif (! $this->option('force') && $variants->has($path)) {
                        $count['skipped']++;
                    } elseif ($variants->generate($path)) {
                        $count['done']++;
                    } else {
                        $count['failed']++;
                    }
                }
            });

            foreach ($count as $key => $value) {
                $totals[$key] += $value;
            }

            $rows[] = [$table, $count['done'], $count['skipped'], $count['missing'], $count['failed']];
        }

        $this->table(['Table', 'Generated', 'Already had', 'File missing', 'Failed'], $rows);

        $this->components->info("ساخته‌شده: {$totals['done']} | از قبل بود: {$totals['skipped']} | فایل گم‌شده: {$totals['missing']} | ناموفق: {$totals['failed']}");

        return $totals['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
