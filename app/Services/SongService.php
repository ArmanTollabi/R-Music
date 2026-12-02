<?php

namespace App\Services;

use App\Enums\AudioQuality;
use App\Enums\PublicationState;
use App\Models\Song;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** ساخت، ویرایش و حذف آهنگ همراه با کاور، فایل‌های صوتی، خواننده‌ها و دسته‌ها. */
class SongService
{
    private const COVER_DIRECTORY = 'songs/covers';

    private const AUDIO_DIRECTORY = 'songs/audio';

    public function __construct(private readonly PublicFileStorage $files)
    {
    }

    /**
     * @param  array<string, mixed>  $data  خروجی SongRequest::validated()
     */
    public function save(Song $song, array $data, User $actor): Song
    {
        return DB::transaction(function () use ($song, $data, $actor) {
            $song->fill([
                'title' => $data['title'],
                'slug' => $data['slug'] ?? null,
                'lyrics' => $data['lyrics'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'published_at' => $this->publishedAt($song, $data),
            ]);

            if (! $song->exists) {
                $song->created_by = $actor->getKey();
            }

            $song->cover_path = $this->files->replace(
                $data['cover_token'] ?? null,
                $song->cover_path,
                self::COVER_DIRECTORY,
                $actor,
                ! empty($data['remove_cover']),
            );

            $song->save();

            // ترتیب انتخاب خواننده‌ها همان ترتیب نمایش است.
            $song->artists()->sync(
                collect($data['artists'] ?? [])->values()->mapWithKeys(fn ($id, $position) => [(int) $id => ['position' => $position]])->all()
            );
            $song->categories()->sync($data['categories'] ?? []);

            $this->syncAudio($song, $data, $actor);

            return $song->unsetRelation('files')->unsetRelation('artists')->unsetRelation('categories');
        });
    }

    public function delete(Song $song): void
    {
        DB::transaction(function () use ($song) {
            Storage::disk(PublicFileStorage::DISK)->deleteDirectory(self::AUDIO_DIRECTORY.'/'.$song->getKey());
            $this->files->delete($song->cover_path);
            $song->delete();
        });
    }

    /**
     * پیش‌نویس: null. زمان‌بندی: تاریخ داده‌شده (UTC). منتشرشده: اگر قبلاً منتشر شده همان تاریخ می‌ماند، وگرنه همین الان.
     */
    private function publishedAt(Song $song, array $data): ?Carbon
    {
        return match (PublicationState::from($data['status'])) {
            PublicationState::Draft => null,
            PublicationState::Scheduled => Carbon::parse($data['published_at'], 'UTC'),
            PublicationState::Published => $song->isPublished() ? $song->published_at : now(),
        };
    }

    /** فایل‌های صوتی با توکن آپلود ایجکسی از پوشه‌ی موقت به پوشه‌ی آهنگ می‌روند. */
    private function syncAudio(Song $song, array $data, User $actor): void
    {
        foreach (AudioQuality::cases() as $quality) {
            $existing = $song->files()->where('quality', $quality->value)->first();
            $token = $data['file_'.$quality->value.'_token'] ?? null;

            if (filled($token) && $this->files->ownsTemporary($token, $actor)) {
                $size = Storage::disk(PublicFileStorage::DISK)->size($token);
                // نام اصلی فایل حفظ می‌شود؛ هر کیفیت پوشه‌ی خودش را دارد تا فایل‌های هم‌نام روی هم نیفتند.
                $directory = self::AUDIO_DIRECTORY.'/'.$song->getKey().'/'.$quality->value;
                $name = $this->files->originalName($token);

                // آپلود دوباره‌ی فایلی هم‌نام با فایل فعلی: اول فایل قبلی برداشته می‌شود تا جابه‌جایی روی ویندوز هم مشکل نداشته باشد.
                if ($existing !== null && $existing->path === $directory.'/'.$name) {
                    $this->files->delete($existing->path);
                }

                $path = $this->files->promote($token, $directory, $name);

                $song->files()->updateOrCreate(['quality' => $quality->value], ['path' => $path, 'size_bytes' => $size]);

                // اگر فایل جدید همان مسیر قبلی را گرفته (هم‌نام)، حذف نکن.
                if ($existing !== null && $existing->path !== $path) {
                    $this->files->delete($existing->path);
                }
            } elseif ($existing !== null && ! empty($data['remove_file_'.$quality->value])) {
                $this->files->delete($existing->path);
                $existing->delete();
            }
        }
    }
}
