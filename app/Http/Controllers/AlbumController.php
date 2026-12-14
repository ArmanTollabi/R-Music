<?php

namespace App\Http\Controllers;

use App\Enums\AudioQuality;
use App\Models\Album;
use App\Models\AlbumTrack;
use App\Services\CommentThread;
use App\Support\Seo\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AlbumController extends Controller
{
    private const PER_PAGE = 24;

    public function index(): View
    {
        return view('albums.index', [
            'albums' => Album::query()->published()->latestPublished()->with('artists')->paginate(self::PER_PAGE),
        ]);
    }

    public function show(Album $album, CommentThread $thread): View
    {
        // پیش‌نویس و زمان‌بندی‌شده در سایت وجود ندارند (فقط در پنل مدیریت دیده می‌شوند).
        abort_unless($album->isPublished(), 404);

        $album->load(['artists', 'categories', 'archives', 'tracks.files']);

        return view('albums.show', [
            'album' => $album,
            'schema' => Schema::forAlbum($album),
            'comments' => $thread->page($album, auth()->user()),
            'commentsCount' => $thread->approvedCount($album),
        ]);
    }

    /** دانلود کل آلبوم (zip/rar) در یک کیفیت. برای همه آزاد است، با محدودیت تعداد روی مسیر. */
    public function download(Album $album, int $quality): StreamedResponse
    {
        abort_unless($album->isPublished(), 404);

        $archive = $album->archives()->where('quality', AudioQuality::from($quality)->value)->first();

        abort_if($archive === null, 404);

        return Storage::disk('public')->download($archive->path, $archive->downloadName());
    }

    /** دانلود یک آهنگ تکی از آلبوم. */
    public function downloadTrack(Album $album, AlbumTrack $track, int $quality): StreamedResponse
    {
        abort_unless($album->isPublished(), 404);
        // ترک باید واقعاً مال همین آلبوم باشد (جلوگیری از دسترسی با ترکیب شناسه‌ها).
        abort_unless((int) $track->album_id === (int) $album->getKey(), 404);

        $file = $track->files()->where('quality', AudioQuality::from($quality)->value)->first();

        abort_if($file === null, 404);

        return Storage::disk('public')->download($file->path, $file->downloadName());
    }
}
