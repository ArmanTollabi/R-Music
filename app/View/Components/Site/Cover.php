<?php

namespace App\View\Components\Site;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * کاور آهنگ، آلبوم، پلی‌لیست یا عکس خواننده. اگر تصویری نباشد، یک جای‌گزین رنگی با آیکون مناسب نشان می‌دهد؛
 * رنگ آن از روی شناسه‌ی رکورد ثابت است (هر بار و در هر صفحه همان رنگ) و هیچ تصویر یا کوئری اضافه‌ای نمی‌خواهد.
 */
class Cover extends Component
{
    /** تعداد رنگ‌های جای‌گزین؛ باید با کلاس‌های cover-tone-* در cover.css برابر باشد. */
    public const TONES = 8;

    public ?string $url;

    public int $tone;

    /** song | album | playlist | artist (برای آیکون) */
    public string $kind;

    public function __construct(
        public Song|Album|Playlist|Artist $model,
        public string $alt = '',
        public int $size = 320,
        public bool $lazy = true,
    ) {
        $this->url = $model instanceof Artist ? $model->photoUrl() : $model->coverUrl();
        $this->tone = abs((int) $model->getKey()) % self::TONES;
        $this->kind = match (true) {
            $model instanceof Song => 'song',
            $model instanceof Album => 'album',
            $model instanceof Playlist => 'playlist',
            $model instanceof Artist => 'artist',
        };
    }

    public function render(): View
    {
        return view('components.site.cover');
    }
}
