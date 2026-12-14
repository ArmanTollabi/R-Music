<?php

namespace App\View\Components\Site;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use App\Services\ImageVariants;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Component;

/**
 * کاور آهنگ، آلبوم، پلی‌لیست، دسته‌بندی یا عکس خواننده. اگر تصویری نباشد، یک جای‌گزین رنگی با آیکون مناسب نشان می‌دهد؛
 * رنگ آن از روی شناسه‌ی رکورد ثابت است (هر بار و در هر صفحه همان رنگ) و هیچ تصویر یا کوئری اضافه‌ای نمی‌خواهد.
 * اگر نسخه‌های کوچک تصویر ساخته شده باشند (ImageVariants)، با srcset نسخه‌ی مناسب اندازه‌ی نمایش بارگذاری می‌شود.
 */
class Cover extends Component
{
    /** تعداد رنگ‌های جای‌گزین؛ باید با کلاس‌های cover-tone-* در cover.css برابر باشد. */
    public const TONES = 8;

    /** آدرس src: نسخه‌ی ۳۲۰ اگر هست، وگرنه فایل اصلی. */
    public ?string $url;

    public ?string $srcset = null;

    public int $tone;

    /** song | album | playlist | artist | category (برای آیکون) */
    public string $kind;

    public function __construct(
        public Song|Album|Playlist|Artist|Category $model,
        public string $alt = '',
        public int $size = 320,
        public bool $lazy = true,
        /** اندازه‌ی نمایش برای مرورگر؛ کارت‌ها ۲۴۰ پیکسل، کاور بزرگ صفحه ۲۸۸ پیکسل. */
        public string $sizes = '240px',
    ) {
        $this->url = $model instanceof Artist ? $model->photoUrl() : $model->coverUrl();
        $this->useVariants($model instanceof Artist ? $model->photo_path : $model->cover_path);
        $this->tone = abs((int) $model->getKey()) % self::TONES;
        $this->kind = match (true) {
            $model instanceof Song => 'song',
            $model instanceof Album => 'album',
            $model instanceof Playlist => 'playlist',
            $model instanceof Artist => 'artist',
            $model instanceof Category => 'category',
        };
    }

    private function useVariants(?string $path): void
    {
        $variants = app(ImageVariants::class);

        if ($path === null || $path === '' || ! $variants->has($path)) {
            return;
        }

        $disk = Storage::disk(ImageVariants::DISK);
        $urls = [];

        foreach (ImageVariants::WIDTHS as $width) {
            $urls[] = $disk->url($variants->pathFor($path, $width)).' '.$width.'w';
        }

        $this->srcset = implode(', ', $urls);
        $this->url = $disk->url($variants->pathFor($path, ImageVariants::PROBE_WIDTH));
    }

    public function render(): View
    {
        return view('components.site.cover');
    }
}
