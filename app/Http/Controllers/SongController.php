<?php

namespace App\Http\Controllers;

use App\Enums\AudioQuality;
use App\Models\Song;
use App\Services\CommentThread;
use App\Services\SongTraffic;
use App\Support\Seo\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SongController extends Controller
{
    private const RELATED_LIMIT = 12;

    private const PER_PAGE = 24;

    /** همه‌ی آهنگ‌های منتشرشده، صفحه‌بندی‌شده و با مرتب‌سازی (?sort=latest|oldest|title). */
    public function index(Request $request): View
    {
        $sort = in_array($request->query('sort'), Song::SORTS, true) ? $request->query('sort') : 'latest';

        return view('songs.index', [
            'songs' => Song::query()->published()->sorted($sort)->with('artists')->paginate(self::PER_PAGE)->withQueryString(),
            'sort' => $sort,
            'sorts' => Song::SORTS,
        ]);
    }

    public function show(Song $song, CommentThread $thread): View
    {
        // پیش‌نویس و زمان‌بندی‌شده در سایت وجود ندارند (فقط در پنل مدیریت دیده می‌شوند).
        abort_unless($song->isPublished(), 404);

        $song->load(['artists', 'categories', 'files'])->loadCount('likedBy');

        return view('songs.show', [
            'song' => $song,
            'schema' => Schema::forSong($song),
            'comments' => $thread->page($song, auth()->user()),
            // شمارنده فقط کامنت‌های تأییدشده (اصلی + پاسخ)؛ در انتظارها حتی برای صاحبشان شمرده نمی‌شوند.
            'commentsCount' => $thread->approvedCount($song),
            'liked' => auth()->check() && $song->likedBy()->whereKey(auth()->id())->exists(),
            'related' => Song::query()->relatedTo($song)->with('artists')->limit(self::RELATED_LIMIT)->get(),
        ]);
    }

    /** دانلود برای همه آزاد است (مهمان هم)، با محدودیت تعداد روی مسیر. */
    public function download(Song $song, int $quality, SongTraffic $traffic): StreamedResponse
    {
        abort_unless($song->isPublished(), 404);

        $file = $song->files()->where('quality', AudioQuality::from($quality)->value)->first();

        abort_if($file === null, 404);

        $stored = basename($file->path);

        // فایل‌های جدید با نام اصلی آپلود ذخیره شده‌اند و همان نام دانلود می‌شود. فایل‌های قدیمی (نام تصادفی) با عنوان آهنگ نام می‌گیرند.
        if (preg_match('/^(128|320)-[a-z0-9]{8}\.mp3$/', $stored) === 1) {
            $stored = Str::of($song->title)->replaceMatches('#[\\\\/:*?"<>|]#u', ' ')->squish()->limit(80, '')->toString().' ['.$quality.'].mp3';
        }

        $traffic->recordDownload($song);

        return Storage::disk('public')->download($file->path, $stored);
    }

    /** پخش آنلاین با Range (برای جلو/عقب کردن). فقط آهنگ منتشرشده. */
    public function stream(Song $song, int $quality): BinaryFileResponse
    {
        abort_unless($song->isPublished(), 404);

        $file = $song->files()->where('quality', AudioQuality::from($quality)->value)->first();

        abort_if($file === null, 404);

        $path = Storage::disk('public')->path($file->path);

        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'audio/mpeg']);
    }
}
