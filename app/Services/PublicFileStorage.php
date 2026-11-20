<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * ذخیره و حذف فایل‌های آپلودی روی دیسک public (کاور، عکس خواننده، آواتار، ...).
 */
class PublicFileStorage
{
    private const DISK = 'public';

    public function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, self::DISK);
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * فایل جدید را ذخیره می‌کند و قبلی را پاک می‌کند.
     * اگر فایل جدیدی نیامده: با $remove=true فایل قبلی حذف می‌شود، وگرنه همان قبلی می‌ماند.
     */
    public function replace(?UploadedFile $new, ?string $old, string $directory, bool $remove = false): ?string
    {
        if ($new !== null) {
            $this->delete($old);

            return $this->store($new, $directory);
        }

        if ($remove) {
            $this->delete($old);

            return null;
        }

        return $old;
    }
}
