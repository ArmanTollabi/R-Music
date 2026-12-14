<?php

namespace App\Support;

use App\Models\Song;
use App\Models\SongFile;
use App\Services\ImageVariants;
use Illuminate\Support\Facades\Storage;

/**
 * شکل یک آهنگ برای پخش‌کننده‌ی سراسری (موتور JS). رادیو هم همین شکل را از سرور می‌گیرد.
 * song باید با روابط artists و files بارگذاری شده باشد.
 */
class PlayerTrack
{
    /** @return array{id: int, title: string, artists: array<int, string>, url: string, cover: ?string, src: string, listen: string} */
    public static function fromSong(Song $song, ?SongFile $file = null): array
    {
        return [
            'id' => $song->getKey(),
            'title' => $song->title,
            'artists' => $song->artists->pluck('name')->all(),
            'url' => route('songs.show', $song),
            'cover' => $song->coverUrl(),
            'src' => $song->streamUrl($file ?? $song->bestFile()),
            'listen' => route('songs.listens', $song),
        ];
    }

    /**
     * تصویر کوچک (۱۶۰ پیکسل WebP) برای کارت‌های کوچک؛ اگر نسخه‌ها ساخته نشده‌اند، همان کاور اصلی.
     * بدون کاور null.
     */
    public static function thumbUrl(Song $song): ?string
    {
        $path = $song->cover_path;

        if ($path === null || $path === '') {
            return null;
        }

        $variants = app(ImageVariants::class);

        if (! $variants->has($path)) {
            return $song->coverUrl();
        }

        return Storage::disk(ImageVariants::DISK)->url($variants->pathFor($path, ImageVariants::WIDTHS[0]));
    }
}
