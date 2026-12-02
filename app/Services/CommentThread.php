<?php

namespace App\Services;

use App\Enums\CommentStatus;
use App\Models\Album;
use App\Models\Comment;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

/**
 * منطق مشترک کامنت‌های زیر آهنگ و زیر آلبوم: خواندن صفحه‌ی کامنت‌ها، شمارنده و ثبت کامنت/پاسخ.
 * بدون کش؛ هر بار از دیتابیس خوانده می‌شود.
 */
class CommentThread
{
    public const PER_PAGE = 10;

    /** کامنت‌های اصلی صفحه‌به‌صفحه؛ پاسخ‌ها زیر هر کدام. تأییدشده‌ها برای همه، در انتظارِ خودِ کاربر فقط برای خودش. */
    public function page(Song|Album|Playlist $subject, ?User $user): LengthAwarePaginator
    {
        return $subject->comments()
            ->whereNull('parent_id')
            ->visibleTo($user)
            ->with(['user', 'replies' => fn ($query) => $query->visibleTo($user)->with('user')])
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], 'comments')
            ->withQueryString();
    }

    /** فقط کامنت‌های تأییدشده (اصلی + پاسخ). */
    public function approvedCount(Song|Album|Playlist $subject): int
    {
        return $subject->comments()->approved()->count();
    }

    /**
     * ثبت کامنت یا پاسخ. فقط به کامنتی که کاربر اجازه‌ی دیدنش را دارد و فقط یک سطح پاسخ:
     * پاسخ به پاسخ زیر کامنت اصلی می‌رود. کامنت نویسنده/سازنده بدون انتظار منتشر می‌شود.
     *
     * @return array{0: Comment, 1: ?Comment} کامنت ساخته‌شده و کامنت اصلیِ پاسخ
     */
    public function post(Song|Album|Playlist $subject, User $user, string $body, ?int $parentId): array
    {
        $parent = null;

        if ($parentId !== null) {
            $parent = Comment::query()->findOrFail($parentId);
            Gate::authorize('view', $parent);
            $parent = $parent->parent_id ? Comment::query()->findOrFail($parent->parent_id) : $parent;
        }

        $comment = $subject->comments()->create([
            'user_id' => $user->getKey(),
            'parent_id' => $parent?->getKey(),
            'body' => $body,
            'status' => CommentStatus::Pending,
        ]);

        if ($user->isStaff()) {
            $comment->approveBy($user);
        }

        return [$comment, $parent];
    }
}
