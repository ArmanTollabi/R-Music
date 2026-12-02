<?php

namespace App\Rules;

use App\Models\User;
use App\Services\PublicFileStorage;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * توکن آپلود ایجکسی باید فایل موقتِ موجود و متعلق به خود کاربر باشد.
 * اگر پسوندها داده شوند، پسوند فایل هم باید یکی از آن‌ها باشد (مثلاً zip/rar برای آرشیو آلبوم).
 */
class TemporaryUpload implements ValidationRule
{
    /** @param  list<string>|null  $extensions */
    public function __construct(private readonly ?User $user, private readonly ?array $extensions = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->user === null || ! app(PublicFileStorage::class)->ownsTemporary((string) $value, $this->user)) {
            $fail(__('admin.errors.invalid_upload'));

            return;
        }

        if ($this->extensions !== null && ! in_array(strtolower(pathinfo((string) $value, PATHINFO_EXTENSION)), $this->extensions, true)) {
            $fail(__('admin.errors.invalid_upload'));
        }
    }
}
