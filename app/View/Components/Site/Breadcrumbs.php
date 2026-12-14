<?php

namespace App\View\Components\Site;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use App\Support\Seo\Breadcrumbs as Trail;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** مسیر صفحه (خانه › بخش › صفحه)؛ همان داده‌ای که در JSON-LD می‌رود، بدون هیچ کوئری. */
class Breadcrumbs extends Component
{
    /** @var list<array{name: string, url: string}> */
    public array $crumbs;

    public function __construct(Song|Album|Artist|Playlist|Category $for)
    {
        $this->crumbs = match (true) {
            $for instanceof Song => Trail::song($for),
            $for instanceof Album => Trail::album($for),
            $for instanceof Artist => Trail::artist($for),
            $for instanceof Playlist => Trail::playlist($for),
            $for instanceof Category => Trail::category($for),
        };
    }

    public function render(): View
    {
        return view('components.site.breadcrumbs');
    }
}
