<?php

namespace App\View\Components\Form;

use App\Services\PublicFileStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Component;

/**
 * آپلود تصویر با برش توسط کاربر و ارسال ایجکسی.
 * فرم دو فیلد پنهان می‌فرستد: {name}_token (توکن آپلود) و remove_{name} (۱ یعنی تصویر فعلی حذف شود).
 */
class ImageUpload extends Component
{
    public string $tokenName;

    public string $removeName;

    public ?string $previewUrl;

    public function __construct(
        public string $name,
        public string $label,
        public ?string $currentUrl = null,
        public float|int $aspect = 1,
        public int $size = 800,
        public ?string $hint = null,
    ) {
        $this->tokenName = $name.'_token';
        $this->removeName = 'remove_'.$name;

        $oldToken = old($this->tokenName);
        $removed = old($this->removeName) === '1';

        if (is_string($oldToken) && str_starts_with($oldToken, PublicFileStorage::TEMP_DIRECTORY.'/')) {
            $this->previewUrl = Storage::disk(PublicFileStorage::DISK)->url($oldToken);
        } else {
            $this->previewUrl = $removed ? null : $currentUrl;
        }
    }

    public function render(): View
    {
        return view('components.form.image-upload');
    }
}
