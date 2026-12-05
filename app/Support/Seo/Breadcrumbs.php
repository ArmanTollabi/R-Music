<?php

namespace App\Support\Seo;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;

/**
 * مسیر صفحه‌ها (خانه › بخش › صفحه). هم برای داده‌ی ساختاریافته و هم برای نمایش در صفحه.
 * هیچ کوئری ندارد؛ مدل‌ها را همان‌طور که کنترلر بارگذاری کرده می‌گیرد.
 */
final class Breadcrumbs
{
    /** @return list<array{name: string, url: string}> */
    public static function song(Song $song): array
    {
        return [...self::section('songs.index', 'site.nav.songs'), self::crumb($song->title, route('songs.show', $song))];
    }

    /** @return list<array{name: string, url: string}> */
    public static function album(Album $album): array
    {
        return [...self::section('albums.index', 'site.nav.albums'), self::crumb($album->title, route('albums.show', $album))];
    }

    /** @return list<array{name: string, url: string}> */
    public static function artist(Artist $artist): array
    {
        return [...self::section('artists.index', 'site.nav.artists'), self::crumb($artist->name, route('artists.show', $artist))];
    }

    /** @return list<array{name: string, url: string}> */
    public static function playlist(Playlist $playlist): array
    {
        return [...self::section('playlists.index', 'site.nav.playlists'), self::crumb($playlist->title, route('playlists.show', $playlist))];
    }

    /**
     * زیردسته: خانه › دسته‌بندی‌ها › والد › زیردسته (والد باید بارگذاری شده باشد).
     *
     * @return list<array{name: string, url: string}>
     */
    public static function category(Category $category): array
    {
        $crumbs = self::section('categories.index', 'site.nav.categories');

        if ($category->relationLoaded('parent') && $category->parent !== null) {
            $crumbs[] = self::crumb($category->parent->name, route('categories.show', $category->parent));
        }

        $crumbs[] = self::crumb($category->name, route('categories.show', $category));

        return $crumbs;
    }

    /** @return list<array{name: string, url: string}> */
    private static function section(string $route, string $labelKey): array
    {
        return [self::crumb(__('site.nav.home'), route('home')), self::crumb(__($labelKey), route($route))];
    }

    /** @return array{name: string, url: string} */
    private static function crumb(string $name, string $url): array
    {
        return ['name' => $name, 'url' => $url];
    }
}
