<?php

namespace App\Support\Seo;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Database\Eloquent\Builder;
use XMLWriter;

/**
 * نقشه‌ی سایت. بدون کش: هر درخواست مستقیم از دیتابیس ساخته می‌شود.
 *
 * ساختار: یک ایندکس (`sitemap.xml`) و چند فایل بخش‌بندی‌شده (`sitemap-songs-1.xml` ...).
 * هر فایل حداکثر $perFile آدرس دارد (سقف استاندارد ۵۰ هزار است). فقط محتوای عمومی و منتشرشده می‌آید.
 */
class Sitemap
{
    public const PER_FILE = 10000;

    /** بخش «pages» ثابت است؛ بقیه از دیتابیس می‌آیند. */
    public const PAGES = 'pages';

    /** نام بخش ← [نام مسیر نمایش، نام پارامتر مسیر]. */
    private const MODEL_SECTIONS = [
        'songs' => ['songs.show', 'song'],
        'albums' => ['albums.show', 'album'],
        'artists' => ['artists.show', 'artist'],
        'categories' => ['categories.show', 'category'],
        'playlists' => ['playlists.show', 'playlist'],
    ];

    private const STATIC_ROUTES = [
        'home', 'songs.index', 'albums.index', 'artists.index', 'categories.index', 'playlists.index', 'radio',
    ];

    public function __construct(private readonly int $perFile = self::PER_FILE)
    {
    }

    /**
     * فایل‌های نقشه: [بخش, شماره‌ی فایل]. بخش‌های خالی نمی‌آیند.
     *
     * @return list<array{0: string, 1: int}>
     */
    public function files(): array
    {
        $files = [[self::PAGES, 1]];

        foreach (array_keys(self::MODEL_SECTIONS) as $section) {
            $pages = (int) ceil($this->query($section)->count() / $this->perFile);

            for ($page = 1; $page <= $pages; $page++) {
                $files[] = [$section, $page];
            }
        }

        return $files;
    }

    /**
     * آدرس‌های یک فایل؛ null یعنی چنین فایلی وجود ندارد (بخش ناشناخته یا شماره‌ی بیرون از بازه).
     *
     * @return list<array{loc: string, lastmod: ?string}>|null
     */
    public function entries(string $section, int $page): ?array
    {
        if ($page < 1) {
            return null;
        }

        if ($section === self::PAGES) {
            return $page === 1
                ? array_map(fn (string $name): array => ['loc' => route($name), 'lastmod' => null], self::STATIC_ROUTES)
                : null;
        }

        if (! isset(self::MODEL_SECTIONS[$section])) {
            return null;
        }

        [$routeName, $param] = self::MODEL_SECTIONS[$section];

        $rows = $this->query($section)->orderBy('id')->forPage($page, $this->perFile)->get();

        // صفحه‌ی اول بخش خالی هم معتبر است (فایل خالی)، ولی ایندکس آن را معرفی نمی‌کند.
        if ($rows->isEmpty() && $page > 1) {
            return null;
        }

        return $rows->map(fn ($row): array => [
            'loc' => route($routeName, [$param => $row->slug]),
            'lastmod' => $row->updated_at?->toAtomString(),
        ])->all();
    }

    public function renderIndex(): string
    {
        $writer = $this->start('sitemapindex');

        foreach ($this->files() as [$section, $page]) {
            $writer->startElement('sitemap');
            $writer->writeElement('loc', route('sitemap.section', ['section' => $section, 'page' => $page]));
            $writer->endElement();
        }

        return $this->finish($writer);
    }

    /** @param  list<array{loc: string, lastmod: ?string}>  $entries */
    public function renderUrlset(array $entries): string
    {
        $writer = $this->start('urlset');

        foreach ($entries as $entry) {
            $writer->startElement('url');
            $writer->writeElement('loc', $entry['loc']);

            if ($entry['lastmod'] !== null) {
                $writer->writeElement('lastmod', $entry['lastmod']);
            }

            $writer->endElement();
        }

        return $this->finish($writer);
    }

    /** فقط آنچه در سایت عمومی دیده می‌شود (همان شرط صفحه‌های عمومی). */
    private function query(string $section): Builder
    {
        $query = match ($section) {
            'songs' => Song::query()->published(),
            'albums' => Album::query()->published(),
            // خواننده‌ی بدون آهنگ منتشرشده صفحه‌ی کم‌محتواست؛ در نقشه نمی‌آید.
            'artists' => Artist::query()->whereHas('songs', fn (Builder $q) => $q->published()),
            'categories' => Category::query(),
            'playlists' => Playlist::query()->publicOnly()->hasPublishedSongs(),
        };

        return $query->select(['id', 'slug', 'updated_at']);
    }

    private function start(string $root): XMLWriter
    {
        $writer = new XMLWriter();
        $writer->openMemory();
        $writer->setIndent(true);
        $writer->startDocument('1.0', 'UTF-8');
        $writer->startElement($root);
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        return $writer;
    }

    private function finish(XMLWriter $writer): string
    {
        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }
}
