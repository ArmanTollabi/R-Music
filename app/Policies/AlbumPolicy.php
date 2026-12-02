<?php

namespace App\Policies;

use App\Models\Album;
use App\Models\User;

class AlbumPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /** آلبوم منتشرشده برای همه؛ پیش‌نویس و زمان‌بندی‌شده فقط برای نویسنده و سازنده. */
    public function view(?User $user, Album $album): bool
    {
        return $album->isPublished() || ($user?->isStaff() ?? false);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Album $album): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Album $album): bool
    {
        return $user->isCreator();
    }
}
