<?php

namespace App\Support\Seo;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Support\Collection;

/**
 * داده‌ی ساختاریافته‌ی schema.org (JSON-LD) برای صفحه‌های عمومی.
 * هیچ کوئری ندارد: فقط مدل‌ها و رابطه‌هایی را می‌خواند که کنترلر قبلاً بارگذاری کرده.
 * خروجی `for*` فهرستی از بلوک‌هاست که مستقیم به پارامتر `schema` لایه‌ی اصلی داده می‌شود.
 */
final class Schema
{
    private const CONTEXT = 'https://schema.org';

    private const LANGUAGE = 'fa';

    private const DESCRIPTION_LIMIT = 300;

    /** سقف آهنگ‌های فهرست‌شده در پلی‌لیست/آلبوم؛ جلوی صفحه‌ی سنگین را می‌گیرد. */
    private const TRACKS_LIMIT = 50;

    /** @return list<array<string, mixed>> */
    public static function forHome(): array
    {
        return [[
            '@context' => self::CONTEXT,
            '@type' => 'WebSite',
            'name' => __('site.name'),
            'url' => route('home'),
            'inLanguage' => self::LANGUAGE,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('search.results').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ]];
    }

    /**
     * آهنگ. لازم است: artists, categories و likedBy_count (loadCount) بارگذاری شده باشند.
     *
     * @return list<array<string, mixed>>
     */
    public static function forSong(Song $song): array
    {
        $likes = (int) ($song->liked_by_count ?? 0);

        return [
            self::clean([
                '@context' => self::CONTEXT,
                '@type' => 'MusicRecording',
                'name' => $song->title,
                'url' => route('songs.show', $song),
                // آهنگ بی‌کلام زبان ندارد.
                'inLanguage' => $song->isInstrumental() ? null : self::LANGUAGE,
                'description' => $song->meta_description ? Meta::excerpt($song->meta_description, self::DESCRIPTION_LIMIT) : null,
                'image' => Meta::absoluteUrl($song->coverUrl()),
                'datePublished' => $song->published_at?->toAtomString(),
                'dateModified' => $song->updated_at?->toAtomString(),
                'isAccessibleForFree' => true,
                'byArtist' => self::artists($song->artists),
                'genre' => $song->categories->pluck('name')->values()->all(),
                'interactionStatistic' => $likes > 0 ? [
                    '@type' => 'InteractionCounter',
                    'interactionType' => 'https://schema.org/LikeAction',
                    'userInteractionCount' => $likes,
                ] : null,
            ]),
            self::breadcrumbs(Breadcrumbs::song($song)),
        ];
    }

    /**
     * آلبوم. لازم است: artists, categories و tracks بارگذاری شده باشند.
     *
     * @return list<array<string, mixed>>
     */
    public static function forAlbum(Album $album): array
    {
        $tracks = $album->tracks->sortBy('position')->values();

        return [
            self::clean([
                '@context' => self::CONTEXT,
                '@type' => 'MusicAlbum',
                'name' => $album->title,
                'url' => route('albums.show', $album),
                'image' => Meta::absoluteUrl($album->coverUrl()),
                'datePublished' => $album->published_at?->toAtomString(),
                'dateModified' => $album->updated_at?->toAtomString(),
                'isAccessibleForFree' => true,
                'byArtist' => self::artists($album->artists),
                'genre' => $album->categories->pluck('name')->values()->all(),
                'numTracks' => $tracks->count(),
                'track' => $tracks->take(self::TRACKS_LIMIT)->map(fn ($track): array => [
                    '@type' => 'MusicRecording',
                    'name' => $track->title,
                    'position' => (int) $track->position,
                ])->all(),
            ]),
            self::breadcrumbs(Breadcrumbs::album($album)),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function forArtist(Artist $artist): array
    {
        return [
            // MusicGroup در schema.org «گروه یا خواننده‌ی تکی» است.
            self::clean([
                '@context' => self::CONTEXT,
                '@type' => 'MusicGroup',
                'name' => $artist->name,
                'url' => route('artists.show', $artist),
                'image' => Meta::absoluteUrl($artist->photoUrl()),
                'description' => Meta::excerpt($artist->meta_description ?: $artist->bio, self::DESCRIPTION_LIMIT) ?: null,
            ]),
            self::breadcrumbs(Breadcrumbs::artist($artist)),
        ];
    }

    /**
     * پلی‌لیست. فقط عمومی‌ها داده‌ی ساختاریافته دارند (خصوصی را فقط صاحبش می‌بیند).
     * لازم است: user بارگذاری شده باشد؛ $songs آهنگ‌های منتشرشده با artists.
     *
     * @param  Collection<int, Song>  $songs
     * @return list<array<string, mixed>>
     */
    public static function forPlaylist(Playlist $playlist, Collection $songs): array
    {
        if (! $playlist->isPublic()) {
            return [];
        }

        return [
            self::clean([
                '@context' => self::CONTEXT,
                '@type' => 'MusicPlaylist',
                'name' => $playlist->title,
                'url' => route('playlists.show', $playlist),
                'description' => Meta::excerpt($playlist->description, self::DESCRIPTION_LIMIT) ?: null,
                'image' => Meta::absoluteUrl($playlist->coverUrl()),
                'dateModified' => $playlist->updated_at?->toAtomString(),
                'author' => $playlist->relationLoaded('user') && $playlist->user !== null
                    ? ['@type' => 'Person', 'name' => $playlist->user->name]
                    : null,
                'numTracks' => $songs->count(),
                'track' => $songs->take(self::TRACKS_LIMIT)->map(fn (Song $song): array => self::clean([
                    '@type' => 'MusicRecording',
                    'name' => $song->title,
                    'url' => route('songs.show', $song),
                    'byArtist' => self::artists($song->artists),
                ]))->values()->all(),
            ]),
            self::breadcrumbs(Breadcrumbs::playlist($playlist)),
        ];
    }

    /**
     * دسته: لازم است parent بارگذاری شده باشد.
     *
     * @return list<array<string, mixed>>
     */
    public static function forCategory(Category $category): array
    {
        return [
            self::clean([
                '@context' => self::CONTEXT,
                '@type' => 'CollectionPage',
                'name' => $category->name,
                'url' => route('categories.show', $category),
                'description' => Meta::excerpt($category->meta_description, self::DESCRIPTION_LIMIT) ?: null,
                'image' => Meta::absoluteUrl($category->coverUrl()),
                'inLanguage' => self::LANGUAGE,
            ]),
            self::breadcrumbs(Breadcrumbs::category($category)),
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => self::CONTEXT,
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $crumb, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ], $crumbs, array_keys($crumbs)),
        ];
    }

    /**
     * @param  iterable<Artist>  $artists
     * @return list<array<string, mixed>>
     */
    private static function artists(iterable $artists): array
    {
        $list = [];

        foreach ($artists as $artist) {
            $list[] = ['@type' => 'MusicGroup', 'name' => $artist->name, 'url' => route('artists.show', $artist)];
        }

        return $list;
    }

    /**
     * مقدارهای خالی (null، رشته‌ی خالی، آرایه‌ی خالی) حذف می‌شوند؛ false و ۰ می‌مانند.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function clean(array $data): array
    {
        return array_filter($data, fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }
}
