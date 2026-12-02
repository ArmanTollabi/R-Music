<?php

namespace App\Services;

use App\Enums\AudioQuality;
use App\Enums\PublicationState;
use App\Models\Album;
use App\Models\AlbumTrack;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** ساخت، ویرایش و حذف آلبوم همراه با کاور، آرشیوهای zip/rar، آهنگ‌های تکی، خواننده‌ها و دسته‌ها. */
class AlbumService
{
    private const COVER_DIRECTORY = 'albums/covers';

    private const ROOT_DIRECTORY = 'albums';

    public function __construct(private readonly PublicFileStorage $files)
    {
    }

    /**
     * @param  array<string, mixed>  $data  خروجی AlbumRequest::validated()
     */
    public function save(Album $album, array $data, User $actor): Album
    {
        return DB::transaction(function () use ($album, $data, $actor) {
            $album->fill([
                'title' => $data['title'],
                'slug' => $data['slug'] ?? null,
                'published_at' => $this->publishedAt($album, $data),
            ]);

            if (! $album->exists) {
                $album->created_by = $actor->getKey();
            }

            $album->cover_path = $this->files->replace(
                $data['cover_token'] ?? null,
                $album->cover_path,
                self::COVER_DIRECTORY,
                $actor,
                ! empty($data['remove_cover']),
            );

            $album->save();

            $album->artists()->sync(
                collect($data['artists'] ?? [])->values()->mapWithKeys(fn ($id, $position) => [(int) $id => ['position' => $position]])->all()
            );
            $album->categories()->sync($data['categories'] ?? []);

            $this->syncArchives($album, $data, $actor);
            $this->syncTracks($album, $data['tracks'] ?? [], $actor);

            return $album->unsetRelation('archives')->unsetRelation('tracks')->unsetRelation('artists')->unsetRelation('categories');
        });
    }

    public function delete(Album $album): void
    {
        DB::transaction(function () use ($album) {
            Storage::disk(PublicFileStorage::DISK)->deleteDirectory(self::ROOT_DIRECTORY.'/'.$album->getKey());
            $this->files->delete($album->cover_path);
            $album->delete();
        });
    }

    private function publishedAt(Album $album, array $data): ?Carbon
    {
        return match (PublicationState::from($data['status'])) {
            PublicationState::Draft => null,
            PublicationState::Scheduled => Carbon::parse($data['published_at'], 'UTC'),
            PublicationState::Published => $album->isPublished() ? $album->published_at : now(),
        };
    }

    /** آرشیو zip/rar هر کیفیت: جایگزینی با توکن جدید، یا حذف با علامت remove_archive_{کیفیت}. */
    private function syncArchives(Album $album, array $data, User $actor): void
    {
        foreach (AudioQuality::cases() as $quality) {
            $existing = $album->archives()->where('quality', $quality->value)->first();
            $token = $data['archive_'.$quality->value.'_token'] ?? null;

            if (filled($token) && $this->files->ownsTemporary($token, $actor)) {
                [$path, $size] = $this->promote($token, self::ROOT_DIRECTORY.'/'.$album->getKey().'/archive/'.$quality->value, $existing?->path);

                $album->archives()->updateOrCreate(['quality' => $quality->value], ['path' => $path, 'size_bytes' => $size]);
            } elseif ($existing !== null && ! empty($data['remove_archive_'.$quality->value])) {
                $this->files->delete($existing->path);
                $existing->delete();
            }
        }
    }

    /**
     * آهنگ‌های تکی: ردیف‌های ارسال‌شده ساخته یا ویرایش می‌شوند (ترتیب ارسال = ترتیب نمایش)،
     * و آهنگ‌هایی که در فرم نیستند (کاربر حذفشان کرده) با فایل‌هایشان پاک می‌شوند.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    private function syncTracks(Album $album, array $rows, User $actor): void
    {
        $existing = $album->tracks()->get()->keyBy('id');
        $keptIds = [];
        $position = 0;

        foreach ($rows as $row) {
            $track = isset($row['id']) && $existing->has((int) $row['id'])
                ? $existing->get((int) $row['id'])
                : new AlbumTrack(['album_id' => $album->getKey()]);

            $track->fill(['title' => $row['title'], 'position' => $position++])->save();
            $keptIds[] = $track->getKey();

            foreach (AudioQuality::cases() as $quality) {
                $file = $track->files()->where('quality', $quality->value)->first();
                $token = $row['file_'.$quality->value.'_token'] ?? null;

                if (filled($token) && $this->files->ownsTemporary($token, $actor)) {
                    [$path, $size] = $this->promote(
                        $token,
                        self::ROOT_DIRECTORY.'/'.$album->getKey().'/tracks/'.$track->getKey().'/'.$quality->value,
                        $file?->path,
                    );

                    $track->files()->updateOrCreate(['quality' => $quality->value], ['path' => $path, 'size_bytes' => $size]);
                } elseif ($file !== null && ! empty($row['remove_file_'.$quality->value])) {
                    $this->files->delete($file->path);
                    $file->delete();
                }
            }
        }

        foreach ($existing->except($keptIds) as $removed) {
            Storage::disk(PublicFileStorage::DISK)->deleteDirectory(self::ROOT_DIRECTORY.'/'.$album->getKey().'/tracks/'.$removed->getKey());
            $removed->delete();
        }
    }

    /**
     * فایل موقت را با نام اصلی به پوشه‌ی نهایی می‌برد و فایل قبلی را (اگر مسیرش فرق دارد) پاک می‌کند.
     *
     * @return array{0: string, 1: int} مسیر نهایی و حجم
     */
    private function promote(string $token, string $directory, ?string $oldPath): array
    {
        $size = Storage::disk(PublicFileStorage::DISK)->size($token);
        $name = $this->files->originalName($token);

        // آپلود دوباره‌ی فایلی هم‌نام با فایل فعلی: اول فایل قبلی برداشته می‌شود تا جابه‌جایی روی ویندوز هم مشکل نداشته باشد.
        if ($oldPath !== null && $oldPath === $directory.'/'.$name) {
            $this->files->delete($oldPath);
        }

        $path = $this->files->promote($token, $directory, $name);

        if ($oldPath !== null && $oldPath !== $path) {
            $this->files->delete($oldPath);
        }

        return [$path, $size];
    }
}
