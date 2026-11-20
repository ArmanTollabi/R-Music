<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** ورود به پنل مدیریت. استفاده: can:accessAdmin,App\Models\User */
    public function accessAdmin(User $user): bool
    {
        return $user->isStaff();
    }

    /** تب آمار سایت. استفاده: can:viewStats,App\Models\User */
    public function viewStats(User $user): bool
    {
        return $user->isCreator();
    }

    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isStaff() || $user->is($model);
    }

    public function create(User $user): bool
    {
        return $user->isCreator();
    }

    /** سازنده همه را؛ هر کاربر مشخصات خودش (نام و آواتار) را. */
    public function update(User $user, User $model): bool
    {
        return $user->isCreator() || $user->is($model);
    }

    /** فقط سازنده، و نه برای خودش (تا سایت بدون سازنده نماند). */
    public function updateRole(User $user, User $model): bool
    {
        return $user->isCreator() && ! $user->is($model);
    }

    /** ایمیل فقط توسط سازنده تغییر می‌کند. */
    public function updateEmail(User $user, User $model): bool
    {
        return $user->isCreator();
    }

    public function delete(User $user, User $model): bool
    {
        return $user->isCreator() && ! $user->is($model);
    }
}
