<?php

namespace App\Policies;

use App\Models\Song;
use App\Models\User;

class SongPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /** آهنگ منتشرشده برای همه؛ پیش‌نویس فقط برای نویسنده و سازنده. */
    public function view(?User $user, Song $song): bool
    {
        return $song->isPublished() || ($user?->isStaff() ?? false);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Song $song): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Song $song): bool
    {
        return $user->isCreator();
    }

    /** لایک فقط برای کاربر لاگین‌شده (پارامتر User اجباری است، پس مهمان رد می‌شود). */
    public function like(User $user, Song $song): bool
    {
        return true;
    }
}
