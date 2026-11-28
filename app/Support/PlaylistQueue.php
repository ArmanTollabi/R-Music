<?php

namespace App\Support;

use App\Models\Song;
use Illuminate\Support\Collection;

/**
 * صف پخش یک پلی‌لیست: فقط آهنگ‌هایی که فایل صوتی دارند، به ترتیب پلی‌لیست.
 * هم صفحه‌ی عمومی و هم داشبورد از همین استفاده می‌کنند تا دو جا جدا نشوند.
 */
class PlaylistQueue
{
    /**
     * @param  Collection<int, Song>  $songs  باید با روابط artists و files بارگذاری شده باشند.
     * @return array{tracks: array<int, array<string, mixed>>, indexById: array<int, int>}
     */
    public static function build(Collection $songs): array
    {
        $queue = $songs->filter(fn (Song $song) => $song->bestFile() !== null)->values();

        return [
            'tracks' => $queue->map(fn (Song $song) => [
                'id' => $song->getKey(),
                'title' => $song->title,
                'artists' => $song->artists->pluck('name')->all(),
                'url' => route('songs.show', $song),
                'cover' => $song->coverUrl(),
                'src' => $song->streamUrl($song->bestFile()),
            ])->all(),
            'indexById' => $queue->pluck('id')->flip()->all(),
        ];
    }
}
