<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * آپلود فایل بزرگ (آرشیو آلبوم) به‌صورت تکه‌تکه.
 * هر تکه در tmp/{user}/chunks/{uploadId}/ ذخیره می‌شود؛ با رسیدن آخرین تکه، فایل کامل ساخته و توکن موقت برگردانده می‌شود.
 * بررسی‌ها: پسوند zip/rar، حداکثر حجم، و امضای واقعی فایل (نه فقط نام).
 */
class ChunkedUpload
{
    /** اندازه‌ی هر تکه (۴ مگابایت؛ کمتر از سقف پیش‌فرض post_max_size در php.ini). */
    public const CHUNK_BYTES = 4 * 1024 * 1024;

    /** سقف حجم کل فایل (۵۰۰ مگابایت). */
    public const MAX_BYTES = 500 * 1024 * 1024;

    public const EXTENSIONS = ['zip', 'rar'];

    public function __construct(private readonly PublicFileStorage $files)
    {
    }

    public static function maxChunks(): int
    {
        return (int) ceil(self::MAX_BYTES / self::CHUNK_BYTES);
    }

    /**
     * @return array{token: string, size: int, name: string}|null  null یعنی هنوز تکه‌ای باقی مانده است.
     */
    public function receive(UploadedFile $chunk, string $uploadId, int $index, int $total, string $originalName, User $user): ?array
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (! in_array($extension, self::EXTENSIONS, true)) {
            throw ValidationException::withMessages(['archive' => __('admin.archive.error_type')]);
        }

        $disk = Storage::disk(PublicFileStorage::DISK);
        $directory = PublicFileStorage::TEMP_DIRECTORY.'/'.$user->getKey().'/chunks/'.$uploadId;

        $chunk->storeAs($directory, $index.'.part', PublicFileStorage::DISK);

        for ($i = 0; $i < $total; $i++) {
            if (! $disk->exists($directory.'/'.$i.'.part')) {
                return null;
            }
        }

        return $this->assemble($directory, $total, $originalName, $extension, $user);
    }

    /** @return array{token: string, size: int, name: string} */
    private function assemble(string $directory, int $total, string $originalName, string $extension, User $user): array
    {
        $disk = Storage::disk(PublicFileStorage::DISK);
        $token = $this->files->temporaryPathFor($user, $originalName, self::EXTENSIONS, $extension);
        $target = $disk->path($token);

        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }

        $out = fopen($target, 'wb');
        $size = 0;

        try {
            for ($i = 0; $i < $total; $i++) {
                $in = fopen($disk->path($directory.'/'.$i.'.part'), 'rb');
                $size += (int) stream_copy_to_stream($in, $out);
                fclose($in);

                if ($size > self::MAX_BYTES) {
                    $this->fail($out, $target, $directory, __('admin.archive.error_size', ['max' => \App\Support\Persian::digits((int) (self::MAX_BYTES / 1048576))]));
                }
            }
        } finally {
            if (is_resource($out)) {
                fclose($out);
            }
        }

        if (! $this->hasValidSignature($target, $extension)) {
            $this->fail(null, $target, $directory, __('admin.archive.error_corrupt'));
        }

        $disk->deleteDirectory($directory);

        return ['token' => $token, 'size' => $size, 'name' => basename($originalName)];
    }

    /** امضای ابتدای فایل باید با پسوند بخواند (zip: PK، rar: Rar!). */
    private function hasValidSignature(string $path, string $extension): bool
    {
        $handle = fopen($path, 'rb');
        $head = $handle ? (string) fread($handle, 8) : '';

        if ($handle) {
            fclose($handle);
        }

        return match ($extension) {
            'zip' => str_starts_with($head, "PK\x03\x04") || str_starts_with($head, "PK\x05\x06"),
            'rar' => str_starts_with($head, "Rar!\x1A\x07"),
            default => false,
        };
    }

    /** @param resource|null $out */
    private function fail($out, string $target, string $directory, string $message): never
    {
        if (is_resource($out)) {
            fclose($out);
        }

        @unlink($target);
        Storage::disk(PublicFileStorage::DISK)->deleteDirectory($directory);

        throw ValidationException::withMessages(['archive' => $message]);
    }
}
