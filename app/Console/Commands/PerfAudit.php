<?php

namespace App\Console\Commands;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use App\Support\Perf\ImageAudit;
use App\Support\Perf\RouteProbe;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PerfAudit extends Command
{
    protected $signature = 'perf:audit
        {--runs=2 : تعداد درخواست برای هر صفحه (آخری، که گرم است، گزارش می‌شود)}
        {--no-explain : بدون EXPLAIN برای کوئری‌های کند}';

    protected $description = 'اندازه‌گیری سرعت صفحه‌های عمومی (کوئری، N+1، کوئری کند) و وزن تصویرها؛ فقط می‌خواند و چیزی نمی‌نویسد.';

    public function handle(RouteProbe $probe): int
    {
        $this->components->info('بررسی سرعت سایت (فقط خواندن؛ صفحه‌ها به‌عنوان مهمان باز می‌شوند)');

        $this->environment();
        $published = $this->counts();

        // آدرس‌ها پیش از اجرای درخواست‌ها ساخته می‌شوند، چون اجرای درخواست «request» برنامه را عوض می‌کند.
        $targets = $this->targets($published);
        $this->pages($probe, $targets);
        $this->images();

        $this->newLine();
        $this->components->info('تمام شد. کل این خروجی را برای بهینه‌سازی بفرستید.');

        return self::SUCCESS;
    }

    private function environment(): void
    {
        $this->components->twoColumnDetail('<options=bold>محیط</>', '');

        $rows = [
            'PHP' => PHP_VERSION,
            'GD / WebP' => (extension_loaded('gd') ? 'yes' : 'NO').' / '.(function_exists('imagewebp') ? 'yes' : 'NO'),
            'Imagick' => extension_loaded('imagick') ? 'yes' : 'no',
            'OPcache (CLI)' => ini_get('opcache.enable_cli') ? 'on' : 'off (CLI; سرور وب جدا تنظیم می‌شود)',
            'memory_limit' => (string) ini_get('memory_limit'),
            'APP_ENV / APP_DEBUG' => config('app.env').' / '.(config('app.debug') ? 'true' : 'false'),
            'config / routes cached' => ($this->laravel->configurationIsCached() ? 'yes' : 'no').' / '.($this->laravel->routesAreCached() ? 'yes' : 'no'),
            'DB' => config('database.default').' '.$this->databaseVersion(),
        ];

        foreach ($rows as $label => $value) {
            $this->components->twoColumnDetail($label, $value);
        }
    }

    private function databaseVersion(): string
    {
        try {
            return (string) (DB::selectOne('select version() as v')->v ?? '');
        } catch (Throwable) {
            return '';
        }
    }

    /** تعداد رکوردها را می‌نویسد و تعداد آهنگ‌های منتشرشده را برمی‌گرداند. */
    private function counts(): int
    {
        $published = Song::query()->published()->count();

        $this->newLine();
        $this->components->twoColumnDetail('<options=bold>حجم داده</>', '');
        $this->components->twoColumnDetail('songs (published / all)', $published.' / '.Song::query()->count());
        $this->components->twoColumnDetail('albums', (string) Album::query()->count());
        $this->components->twoColumnDetail('artists', (string) Artist::query()->count());
        $this->components->twoColumnDetail('categories', (string) Category::query()->count());
        $this->components->twoColumnDetail('playlists', (string) Playlist::query()->count());
        $this->components->twoColumnDetail('comments', (string) DB::table('comments')->count());

        return $published;
    }

    /** @return array<string, string> برچسب ← آدرس نسبی */
    private function targets(int $published): array
    {
        $targets = [
            'home' => route('home', [], false),
            'songs' => route('songs.index', [], false),
        ];

        foreach (array_diff(Song::SORTS, ['latest']) as $sort) {
            $targets["songs ?sort={$sort}"] = route('songs.index', ['sort' => $sort], false);
        }

        if ($published > 1000) {
            $targets['songs page 40'] = route('songs.index', ['page' => 40], false);
            $targets['songs sort=title page 40'] = route('songs.index', ['sort' => 'title', 'page' => 40], false);
        }

        $song = Song::query()->published()->orderBy('id')->offset(intdiv($published, 2))->limit(1)->first(['id', 'slug', 'title']);
        $album = Album::query()->published()->first(['id', 'slug']);
        $artist = Artist::query()->whereHas('songs', fn ($q) => $q->published())->first(['id', 'slug']);
        $category = Category::query()->roots()->first(['id', 'slug']);
        $playlist = Playlist::query()->publicOnly()->hasPublishedSongs()->first(['id', 'slug']);

        $song && $targets['song show'] = route('songs.show', ['song' => $song->slug], false);
        $album && $targets['album show'] = route('albums.show', ['album' => $album->slug], false);
        $artist && $targets['artist show'] = route('artists.show', ['artist' => $artist->slug], false);
        $category && $targets['category show'] = route('categories.show', ['category' => $category->slug], false);
        $playlist && $targets['playlist show'] = route('playlists.show', ['playlist' => $playlist->slug], false);

        foreach (['albums.index', 'artists.index', 'categories.index', 'playlists.index', 'radio'] as $name) {
            $targets[$name] = route($name, [], false);
        }

        $term = $song ? $this->searchTerm($song->title) : 'آهنگ';
        $targets['search (live JSON)'] = route('search', ['q' => $term], false);
        $targets['search results'] = route('search.results', ['q' => $term], false);

        $targets['sitemap index'] = route('sitemap.index', [], false);
        $published > 0 && $targets['sitemap songs-1'] = route('sitemap.section', ['section' => 'songs', 'page' => 1], false);

        return $targets;
    }

    /** اولین کلمه‌ی «واقعی» عنوان برای جستجو (کلمه‌های خیلی کوتاه همه‌چیز را پیدا می‌کنند). */
    private function searchTerm(string $title): string
    {
        foreach (preg_split('/\s+/u', trim($title)) ?: [] as $word) {
            if (mb_strlen($word) >= 3) {
                return $word;
            }
        }

        return 'آهنگ';
    }

    /** @param  array<string, string>  $targets */
    private function pages(RouteProbe $probe, array $targets): void
    {
        $this->newLine();
        $this->components->twoColumnDetail('<options=bold>صفحه‌ها</>', '(اجرای گرم)');

        $runs = max(1, (int) $this->option('runs'));
        $rows = [];
        $details = [];

        foreach ($targets as $label => $uri) {
            $result = $probe->run($uri, $runs);

            $flags = [];
            $result['status'] >= 400 && $flags[] = 'HTTP '.$result['status'];
            $result['duplicates'] !== [] && $flags[] = 'N+1';
            $result['slow'] !== [] && $flags[] = 'slow SQL';
            $result['queries'] > 25 && $flags[] = 'many queries';

            $rows[] = [$label, $result['status'], $result['queries'], $result['sql_ms'], $result['total_ms'], $result['kb'], implode(', ', $flags)];

            if ($result['duplicates'] !== [] || $result['slow'] !== []) {
                $details[$label] = $result;
            }
        }

        $this->table(['Page', 'HTTP', 'Queries', 'SQL ms', 'Total ms', 'HTML KB', 'Flags'], $rows);

        foreach ($details as $label => $result) {
            $this->newLine();
            $this->components->twoColumnDetail("<options=bold>{$label}</>", '');

            foreach ($result['duplicates'] as $duplicate) {
                $this->line("  N+1 ×{$duplicate['count']}: ".$this->shorten($duplicate['sql']));
            }

            foreach ($result['slow'] as $slow) {
                $this->line("  slow {$slow['ms']}ms: ".$this->shorten($slow['sql']));

                foreach ($this->explain($slow['sql'], $slow['bindings']) as $line) {
                    $this->line('      '.$line);
                }
            }
        }
    }

    private function shorten(string $sql): string
    {
        return Str::limit(trim((string) preg_replace('/\s+/', ' ', $sql)), 220);
    }

    /**
     * خلاصه‌ی EXPLAIN: جدول، نوع دسترسی (ALL یعنی پیمایش کل جدول)، ایندکس و تعداد ردیف تخمینی.
     *
     * @param  array<int, mixed>  $bindings
     * @return list<string>
     */
    private function explain(string $sql, array $bindings): array
    {
        if ($this->option('no-explain') || ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) || ! Str::startsWith(ltrim(strtolower($sql)), 'select')) {
            return [];
        }

        try {
            return array_map(
                fn ($row): string => sprintf('%s: type=%s key=%s rows=%s extra=%s', $row->table ?? '-', $row->type ?? '-', $row->key ?? '-', $row->rows ?? '-', $row->Extra ?? ''),
                DB::select('EXPLAIN '.$sql, $bindings),
            );
        } catch (Throwable $e) {
            return ['EXPLAIN failed: '.Str::limit($e->getMessage(), 120)];
        }
    }

    private function images(): void
    {
        $this->newLine();
        $this->components->twoColumnDetail('<options=bold>تصویرها</>', '(نمونه‌ی تصادفی)');

        $report = (new ImageAudit())->report();

        if ($report === []) {
            $this->line('  هیچ تصویری آپلود نشده است.');

            return;
        }

        $rows = [];

        foreach ($report as $table => $row) {
            $rows[] = [$table, $row['total'], $row['sampled'], $row['missing'], $row['avg_kb'], $row['max_kb'], $row['avg_px'], $row['heavy_pct'].'%', $row['wide_pct'].'%'];
        }

        $this->table(['Table', 'With image', 'Sampled', 'Missing', 'Avg KB', 'Max KB', 'Avg px', '>'.ImageAudit::HEAVY_KB.'KB', '>'.ImageAudit::WIDE_PX.'px'], $rows);
    }
}
