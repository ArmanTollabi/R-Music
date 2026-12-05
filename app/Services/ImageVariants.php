<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * نسخه‌های کوچک WebP از تصویرهای آپلودشده (کاور و عکس خواننده)، کنار فایل اصلی:
 * songs/covers/abc.jpg ← songs/covers/abc-160.webp، abc-320.webp، abc-640.webp.
 *
 * کارت‌ها ۲۴۰ پیکسلی‌اند ولی فایل اصلی تا ۸۰۰ پیکسل است؛ نسخه‌ی کوچک وزن هر کارت را چند برابر کم می‌کند.
 * هر سه نسخه همیشه با هم ساخته می‌شوند (کوچک‌تر از اصل بزرگ نمی‌شود)، پس وجود نسخه‌ی ۳۲۰ یعنی همه هستند.
 * بدون GD/WebP هیچ کاری نمی‌کند و سایت با فایل اصلی کار می‌کند.
 */
class ImageVariants
{
    public const DISK = 'public';

    /** @var list<int> */
    public const WIDTHS = [160, 320, 640];

    /** عرضی که برای تشخیص «نسخه‌ها ساخته شده‌اند» بررسی می‌شود. */
    public const PROBE_WIDTH = 320;

    public const QUALITY = 82;

    /** تصویرهای بزرگ‌تر از این (پیکسل) به‌خاطر حافظه پردازش نمی‌شوند. */
    private const MAX_PIXELS = 40_000_000;

    private const SOURCE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public static function supported(): bool
    {
        return extension_loaded('gd') && function_exists('imagewebp');
    }

    public function isImage(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::SOURCE_EXTENSIONS, true);
    }

    public function pathFor(string $path, int $width): string
    {
        $info = pathinfo($path);
        $directory = ($info['dirname'] ?? '.') === '.' ? '' : $info['dirname'].'/';

        return $directory.$info['filename'].'-'.$width.'.webp';
    }

    /** آیا نسخه‌های این تصویر ساخته شده‌اند؟ (فقط یک بررسی روی دیسک) */
    public function has(string $path): bool
    {
        return $this->isImage($path) && Storage::disk(self::DISK)->exists($this->pathFor($path, self::PROBE_WIDTH));
    }

    /** نسخه‌ها را می‌سازد؛ true فقط وقتی هر سه نوشته شوند. هیچ‌وقت استثنا پرتاب نمی‌کند. */
    public function generate(string $path): bool
    {
        if (! self::supported() || ! $this->isImage($path)) {
            return false;
        }

        try {
            $disk = Storage::disk(self::DISK);
            $bytes = $disk->get($path);
            $info = $bytes === null ? false : @getimagesizefromstring($bytes);

            if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
                return false;
            }

            $source = @imagecreatefromstring($bytes);

            if ($source === false) {
                return false;
            }

            foreach (self::WIDTHS as $width) {
                $scaled = imagescale($source, min($width, $info[0]), -1, IMG_BICUBIC);

                if ($scaled === false) {
                    return false;
                }

                imagealphablending($scaled, false);
                imagesavealpha($scaled, true);

                ob_start();
                imagewebp($scaled, null, self::QUALITY);
                $data = (string) ob_get_clean();

                if ($data === '' || ! $disk->put($this->pathFor($path, $width), $data)) {
                    return false;
                }
            }

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    public function delete(string $path): void
    {
        if ($this->isImage($path)) {
            Storage::disk(self::DISK)->delete(array_map(fn (int $width): string => $this->pathFor($path, $width), self::WIDTHS));
        }
    }
}
