<?php

namespace App\View\Components\Form;

use App\Models\SongFile;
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

    public function __construct(
        public string $name,
        public string $label,
        public ?SongFile $current = null,
    ) {
        $this->tokenName = $name.'_token';
        $this->removeName = 'remove_'.$name;
        $this->hasSaved = $current !== null;

        $oldToken = old($this->tokenName);
        $removed = old($this->removeName) === '1';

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

    public function render(): View
    {
        return view('components.form.audio-upload');
    }
}
