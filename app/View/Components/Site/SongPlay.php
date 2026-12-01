<?php

namespace App\View\Components\Site;

use App\Enums\AudioQuality;
use App\Models\Song;
use App\Support\PlayerTrack;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** دکمه‌ی پخش صفحه‌ی آهنگ. انتخاب فایل پیش‌نمایش و ساخت داده‌ی آهنگ برای موتور پخش اینجاست، نه در blade. */
class SongPlay extends Component
{
    /** داده‌ی آهنگ برای موتور پخش (JSON). */
    public string $track;

    public function __construct(public Song $song)
    {
        // رابطه‌ی files از کنترلر لود شده است؛ ۱۲۸ ترجیح داده می‌شود چون سبک‌تر است.
        $file = $song->fileFor(AudioQuality::Kbps128) ?? $song->files->first();

        $this->track = json_encode(PlayerTrack::fromSong($song, $file), JSON_UNESCAPED_UNICODE);
    }

    public function render(): View
    {
        return view('components.site.song-play');
    }
}
