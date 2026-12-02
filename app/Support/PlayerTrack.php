<?php

namespace App\Support;

use App\Models\Song;
use App\Models\SongFile;

/**
 * شکل یک آهنگ برای پخش‌کننده‌ی سراسری (موتور JS). رادیو هم همین شکل را از سرور می‌گیرد.
 * song باید با روابط artists و files بارگذاری شده باشد.
 */
class PlayerTrack
{
    /** @return array{id: int, title: string, artists: array<int, string>, url: string, cover: ?string, src: string} */
    public static function fromSong(Song $song, ?SongFile $file = null): array
    {
        return [
            'id' => $song->getKey(),
            'title' => $song->title,
            'artists' => $song->artists->pluck('name')->all(),
            'url' => route('songs.show', $song),
            'cover' => $song->coverUrl(),
            'src' => $song->streamUrl($file ?? $song->bestFile()),
        ];
    }
}
