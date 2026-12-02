<?php

namespace App\View\Components\Form;

use App\Models\AlbumArchive;
use App\Services\PublicFileStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Component;

/**
 * آپلود ایجکسی و تکه‌تکه‌ی فایل zip/rar آلبوم با درصد پیشرفت، لغو، تغییر و حذف.
 * فیلدهای پنهان: archive_{کیفیت}_token (توکن) و remove_archive_{کیفیت} (۱ یعنی فایل ذخیره‌شده حذف شود).
 */
class ArchiveUpload extends Component
{
    public string $tokenName;

    public string $removeName;

    public string $state = 'empty';

    public ?string $fileName = null;

    public ?int $size = null;

    public bool $hasSaved;

    public function __construct(
        public string $name,
        public string $label,
        public ?AlbumArchive $current = null,
    ) {
        $this->tokenName = $name.'_token';
        $this->removeName = 'remove_'.$name;
        $this->hasSaved = $current !== null;

        $oldToken = old($this->tokenName);
        $removed = old($this->removeName) === '1';
        $disk = Storage::disk(PublicFileStorage::DISK);

        if (is_string($oldToken) && str_starts_with($oldToken, PublicFileStorage::TEMP_DIRECTORY.'/') && $disk->exists($oldToken)) {
            $this->state = 'ready';
            $this->size = $disk->size($oldToken);
            $this->fileName = app(PublicFileStorage::class)->originalName($oldToken);
        } elseif ($current !== null && ! $removed) {
            $this->state = 'ready';
            $this->size = $current->size_bytes;
            $this->fileName = $current->downloadName();
        }
    }

    public function render(): View
    {
        return view('components.form.archive-upload');
    }
}
