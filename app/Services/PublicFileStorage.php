<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * ذخیره و حذف فایل‌های آپلودی روی دیسک public (کاور، عکس خواننده، آواتار، ...).
 *
 * جریان آپلود ایجکسی: تصویر برش‌خورده اول در پوشه‌ی موقت tmp/{user_id}/ ذخیره می‌شود و یک «توکن» (مسیر نسبی) برمی‌گردد.
 * هنگام ذخیره‌ی فرم، فایل از پوشه‌ی موقت به پوشه‌ی نهایی منتقل می‌شود.
 */
class PublicFileStorage
{
    public const DISK = 'public';

    public const TEMP_DIRECTORY = 'tmp';

    public function storeTemporary(UploadedFile $file, User $user): string
    {
        return $file->store(self::TEMP_DIRECTORY.'/'.$user->getKey(), self::DISK);
    }

    /** آیا این مسیر دقیقاً یک فایل موقت موجود متعلق به همین کاربر است؟ */
    public function ownsTemporary(?string $path, User $user): bool
    {
        if ($path === null || $path === '' || str_contains($path, '..')) {
            return false;
        }

        $pattern = '#^'.self::TEMP_DIRECTORY.'/'.preg_quote((string) $user->getKey(), '#').'/[A-Za-z0-9._-]+$#';

        return preg_match($pattern, $path) === 1 && Storage::disk(self::DISK)->exists($path);
    }

    /** فایل موقت را به پوشه‌ی نهایی منتقل می‌کند و مسیر نهایی را برمی‌گرداند. */
    public function promote(string $temporaryPath, string $directory, ?string $name = null): string
    {
        $target = trim($directory, '/').'/'.($name ?? basename($temporaryPath));

        Storage::disk(self::DISK)->move($temporaryPath, $target);

        return $target;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * مسیر نهایی تصویر را برمی‌گرداند:
     * - توکن معتبر: فایل جدید منتقل و فایل قبلی پاک می‌شود.
     * - بدون توکن و با $remove: فایل قبلی پاک می‌شود.
     * - در غیر این صورت همان فایل قبلی می‌ماند.
     */
    public function replace(?string $token, ?string $old, string $directory, User $user, bool $remove = false): ?string
    {
        if (filled($token)) {
            if (! $this->ownsTemporary($token, $user)) {
                return $old;
            }

            $new = $this->promote($token, $directory);
            $this->delete($old);

            return $new;
        }

        if ($remove) {
            $this->delete($old);

            return null;
        }

        return $old;
    }

    /** فایل‌های موقتی که بیش از چند ساعت مانده‌اند پاک می‌شوند (آپلودهایی که فرمشان هیچ‌وقت ذخیره نشد). */
    public function purgeStaleTemporary(int $hours = 24): void
    {
        $disk = Storage::disk(self::DISK);
        $limit = now()->subHours($hours)->getTimestamp();

        foreach ($disk->allFiles(self::TEMP_DIRECTORY) as $file) {
            if ($disk->lastModified($file) < $limit) {
                $disk->delete($file);
            }
        }
    }
}
