<?php

namespace App\View\Components\Form;

use Illuminate\Database\Eloquent\Model;
use App\Services\PublicFileStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Component;

/**
 * آپلود ایجکسی فایل صوتی با درصد پیشرفت، لغو، تغییر و حذف.
 * فرم دو فیلد پنهان می‌فرستد: {name}_token (توکن آپلود) و remove_{name} (۱ یعنی فایل ذخیره‌شده حذف شود).
 * state اولیه: empty (بدون فایل) | ready (فایل ذخیره‌شده یا آپلودشده‌ی قبلی).
 */
class AudioUpload extends Component
{
    public string $tokenName;

    public string $removeName;

    public string $state = 'empty';

    public ?string $url = null;

    public ?string $fileName = null;

    public ?int $size = null;

    public bool $hasSaved;

    /** شناسه‌ی امن برای id در HTML (نام‌های آرایه‌ای مثل tracks[0][file_128] براکت دارند). */
    public string $domId;

    /** کلید خطا و old() به‌صورت نقطه‌ای (tracks.0.file_128_token). */
    public string $dotKey;

    public ?string $oldToken = null;

    public ?string $oldRemove = null;

    /**
     * $current می‌تواند SongFile یا AlbumTrackFile باشد (هر دو url()، size_bytes و path دارند).
     * برای فیلدهای آرایه‌ای، نام فیلدهای توکن و حذف را صریح بده.
     */
    public function __construct(
        public string $name,
        public string $label,
        public ?Model $current = null,
        ?string $tokenField = null,
        ?string $removeField = null,
    ) {
        $this->tokenName = $tokenField ?? $name.'_token';
        $this->removeName = $removeField ?? 'remove_'.$name;
        $this->hasSaved = $current !== null;
        $this->domId = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');
        $this->dotKey = self::dotted($this->tokenName);

        $oldToken = old($this->dotKey);
        $removed = old(self::dotted($this->removeName)) === '1';
        $this->oldToken = is_string($oldToken) ? $oldToken : null;
        $this->oldRemove = old(self::dotted($this->removeName));

        if (is_string($oldToken) && str_starts_with($oldToken, PublicFileStorage::TEMP_DIRECTORY.'/')
            && Storage::disk(PublicFileStorage::DISK)->exists($oldToken)) {
            $this->state = 'ready';
            $this->url = Storage::disk(PublicFileStorage::DISK)->url($oldToken);
            $this->size = Storage::disk(PublicFileStorage::DISK)->size($oldToken);
        } elseif ($current !== null && ! $removed) {
            $this->state = 'ready';
            $this->url = $current->url();
            $this->size = $current->size_bytes;
            $this->fileName = basename($current->path);
        }
    }

    /** tracks[0][file_128_token] → tracks.0.file_128_token */
    private static function dotted(string $name): string
    {
        return rtrim(str_replace(['][', '[', ']'], ['.', '.', ''], $name), '.');
    }

    public function render(): View
    {
        return view('components.form.audio-upload');
    }
}
