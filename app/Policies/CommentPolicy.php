<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /** تأییدشده برای همه؛ در انتظار فقط برای صاحبش و نویسنده/سازنده. */
    public function view(?User $user, Comment $comment): bool
    {
        if ($comment->isApproved()) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $user->isStaff() || $comment->user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** تغییر وضعیت (تأیید یا بازگرداندن به انتظار). */
    public function moderate(User $user, Comment $comment): bool
    {
        return $user->isStaff();
    }

    /** ویرایش متن: فقط نویسنده/سازنده و فقط برای کامنت منتشرشده. */
    public function update(User $user, Comment $comment): bool
    {
        return $user->isStaff() && $comment->isApproved();
    }

    /** سازنده هر کامنتی را؛ بقیه فقط کامنت خودشان را. */
    public function delete(User $user, Comment $comment): bool
    {
        return $user->isCreator() || $comment->user_id === $user->getKey();
    }
}
