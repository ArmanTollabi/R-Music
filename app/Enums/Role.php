<?php

namespace App\Enums;

enum Role: string
{
    case User = 'user';
    case Author = 'author';
    case Creator = 'creator';

    public function label(): string
    {
        return __('enums.role.'.$this->value);
    }

    /** نویسنده یا سازنده: کسانی که به پنل مدیریت دسترسی دارند. */
    public function isStaff(): bool
    {
        return $this === self::Author || $this === self::Creator;
    }
}
