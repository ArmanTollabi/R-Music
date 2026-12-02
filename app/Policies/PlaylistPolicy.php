<?php

namespace App\Policies;

use App\Enums\PlaylistVisibility;
use App\Models\Playlist;
use App\Models\User;

class PlaylistPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /** عمومی برای همه؛ خصوصی فقط برای صاحبش. */
    public function view(?User $user, Playlist $playlist): bool
    {
        return $playlist->visibility === PlaylistVisibility::Public || $playlist->isOwnedBy($user);
    }

    /** هر کاربر واردشده؛ سقف تعداد در PlaylistService بررسی می‌شود. */
    public function create(User $user): bool
    {
        return true;
    }

    /** ویرایش نام/کاور/نمایش و افزودن یا برداشتن آهنگ: فقط صاحب. */
    public function update(User $user, Playlist $playlist): bool
    {
        return $playlist->isOwnedBy($user);
    }

    /** صاحب؛ و سازنده‌ی سایت برای نظارت. */
    public function delete(User $user, Playlist $playlist): bool
    {
        return $playlist->isOwnedBy($user) || $user->isCreator();
    }

    /** پسند و کامنت: هر کاربر واردشده روی پلی‌لیستی که می‌تواند ببیند. */
    public function interact(User $user, Playlist $playlist): bool
    {
        return $this->view($user, $playlist);
    }
}
