<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    public function __construct(private readonly ImageVariants $variants)
    {
    }

    public function storeTemporary(UploadedFile $file, User $user): string
    {
        return $file->store(self::TEMP_DIRECTORY.'/'.$user->getKey(), self::DISK);
    }

    /** جداکننده‌ی پیشوند تصادفی و نام اصلی در فایل موقت صوتی. */
    private const NAME_SEPARATOR = '__';

    /**
     * فایل صوتی را موقت و با «نام اصلی» ذخیره می‌کند (با پیشوند تصادفی تا فایل‌های هم‌نام قاطی نشوند).
     * نام اصلی هنگام ذخیره‌ی نهایی با originalName() دوباره بیرون کشیده می‌شود.
     */
    public function storeTemporaryNamed(UploadedFile $file, User $user): string
    {
        $name = Str::lower(Str::random(8)).self::NAME_SEPARATOR.$this->safeName($file);

        return $file->storeAs(self::TEMP_DIRECTORY.'/'.$user->getKey(), $name, self::DISK);
    }

    /** نام اصلی فایل موقت (بدون پیشوند تصادفی). */
    public function originalName(string $temporaryPath): string
    {
        $base = basename($temporaryPath);
        $position = strpos($base, self::NAME_SEPARATOR);

        return $position === false ? $base : substr($base, $position + strlen(self::NAME_SEPARATOR));
    }

    /** نام امن از روی نام اصلی: بدون مسیر و نویسه‌های خطرناک، با پسوند mp3/mpga. */
    private function safeName(UploadedFile $file): string
    {
        return $this->safeFileName($file->getClientOriginalName(), ['mp3', 'mpga'], 'mp3');
    }

    /**
     * نام امن فایل: فقط پسوندهای مجاز (وگرنه پسوند پیش‌فرض)، بدون مسیر، نقطه‌ی اضافه و نویسه‌های خطرناک.
     *
     * @param  list<string>  $extensions
     */
    public function safeFileName(string $original, array $extensions, string $default): string
    {
        $extension = Str::lower(pathinfo($original, PATHINFO_EXTENSION));
        $extension = in_array($extension, $extensions, true) ? $extension : $default;

        $base = pathinfo($original, PATHINFO_FILENAME);
        // نقطه هم حذف می‌شود تا نام‌هایی مثل a.php.mp3 ساخته نشود.
        $base = preg_replace('/[^\p{L}\p{N}_ ()\[\]-]+/u', ' ', $base) ?? '';
        $base = trim(preg_replace('/\s+/u', ' ', $base) ?? '', " .-_");
        $base = Str::limit($base, 100, '');
        $base = trim($base, " .-_");

        return ($base === '' ? ($default === 'mp3' ? 'audio' : 'file') : $base).'.'.$extension;
    }

    /** مسیر موقت جدید برای فایلی که از تکه‌ها ساخته می‌شود (با پیشوند تصادفی و نام اصلی). */
    public function temporaryPathFor(User $user, string $original, array $extensions, string $default): string
    {
        return self::TEMP_DIRECTORY.'/'.$user->getKey().'/'.Str::lower(Str::random(8)).self::NAME_SEPARATOR.$this->safeFileName($original, $extensions, $default);
    }

    /** آیا این مسیر دقیقاً یک فایل موقت موجود متعلق به همین کاربر است؟ */
    public function ownsTemporary(?string $path, User $user): bool
    {
        if ($path === null || $path === '' || str_contains($path, '..')) {
            return false;
        }

        // نام فایل می‌تواند فارسی و شامل فاصله و پرانتز باشد (نام اصلی آپلود)، ولی هرگز «/»، «\\» یا «..» ندارد.
        $pattern = '#^'.self::TEMP_DIRECTORY.'/'.preg_quote((string) $user->getKey(), '#').'/[\p{L}\p{N}][\p{L}\p{N}._ ()\[\]-]*$#u';

        return preg_match($pattern, $path) === 1 && Storage::disk(self::DISK)->exists($path);
    }

    /** فایل موقت را به پوشه‌ی نهایی منتقل می‌کند و مسیر نهایی را برمی‌گرداند. */
    public function promote(string $temporaryPath, string $directory, ?string $name = null): string
    {
        $target = trim($directory, '/').'/'.($name ?? basename($temporaryPath));

        Storage::disk(self::DISK)->move($temporaryPath, $target);

        return $target;
    }

    /** فایل را پاک می‌کند؛ اگر تصویر باشد نسخه‌های کوچکش هم پاک می‌شوند. */
    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk(self::DISK)->delete($path);
            $this->variants->delete($path);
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
            // نسخه‌های کوچک همین‌جا ساخته می‌شوند؛ اگر نشد (مثلاً بدون GD)، سایت با فایل اصلی کار می‌کند.
            $this->variants->generate($new);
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
