<?php

namespace App\Http\Controllers;

use App\Enums\AudioQuality;
use App\Models\Song;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SongController extends Controller
{
    private const RELATED_LIMIT = 12;

    private const COMMENTS_PER_PAGE = 10;

    public function show(Song $song): View
    {
        // پیش‌نویس و زمان‌بندی‌شده در سایت وجود ندارند (فقط در پنل مدیریت دیده می‌شوند).
        abort_unless($song->isPublished(), 404);

        $song->load(['artists', 'categories', 'files'])->loadCount('likedBy');

        $user = auth()->user();

        // کامنت‌های اصلی صفحه‌به‌صفحه؛ پاسخ‌ها زیر هر کدام. تأییدشده‌ها برای همه، در انتظارِ خودِ کاربر فقط برای خودش.
        $comments = $song->comments()
            ->whereNull('parent_id')
            ->visibleTo($user)
            ->with(['user', 'replies' => fn ($query) => $query->visibleTo($user)->with('user')])
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::COMMENTS_PER_PAGE, ['*'], 'comments')
            ->withQueryString();

        return view('songs.show', [
            'song' => $song,
            'comments' => $comments,
            'liked' => auth()->check() && $song->likedBy()->whereKey(auth()->id())->exists(),
            'related' => Song::query()->relatedTo($song)->with('artists')->limit(self::RELATED_LIMIT)->get(),
        ]);
    }

    /** دانلود برای همه آزاد است (مهمان هم)، با محدودیت تعداد روی مسیر. */
    public function download(Song $song, int $quality): StreamedResponse
    {
        abort_unless($song->isPublished(), 404);

        $file = $song->files()->where('quality', AudioQuality::from($quality)->value)->first();

        abort_if($file === null, 404);

        $name = Str::of($song->title)->replaceMatches('#[\\\\/:*?"<>|]#u', ' ')->squish()->limit(80, '')->toString();

        return Storage::disk('public')->download($file->path, $name.' ['.$quality.'].mp3');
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
