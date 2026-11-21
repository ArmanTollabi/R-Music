<?php

namespace App\Rules;

use App\Models\User;
use App\Services\PublicFileStorage;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** توکن آپلود ایجکسی باید فایل موقتِ موجود و متعلق به خود کاربر باشد. */
class TemporaryUpload implements ValidationRule
{
    public function __construct(private readonly ?User $user)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->user === null || ! app(PublicFileStorage::class)->ownsTemporary((string) $value, $this->user)) {
            $fail(__('admin.errors.invalid_upload'));
        }
    }
}
