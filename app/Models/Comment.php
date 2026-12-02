<?php

namespace App\Models;

use App\Enums\CommentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'song_id',
        'album_id',
        'playlist_id',
        'user_id',
        'parent_id',
        'body',
        'status',
        'approved_by',
        'approved_at',
        'edited_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CommentStatus::class,
            'approved_at' => 'datetime',
            'edited_at' => 'datetime',
        ];
    }

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    /** آهنگ، آلبوم یا پلی‌لیستی که کامنت زیر آن است. */
    public function subject(): Song|Album|Playlist|null
    {
        return match (true) {
            $this->song_id !== null => $this->song,
            $this->album_id !== null => $this->album,
            default => $this->playlist,
        };
    }

    /** نوع موضوع: song | album | playlist (برای ساختن لینک و برچسب). */
    public function subjectKind(): string
    {
        return match (true) {
            $this->song_id !== null => 'song',
            $this->album_id !== null => 'album',
            default => 'playlist',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', CommentStatus::Approved);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', CommentStatus::Pending);
    }

    /** کامنت‌های تأییدشده برای همه، و کامنت‌های خود کاربر (حتی در انتظار) فقط برای خودش. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('status', CommentStatus::Approved);

            if ($user !== null) {
                $q->orWhere('user_id', $user->getKey());
            }
        });
    }

    /** جستجو در متن کامنت و نام نویسنده‌ی آن (پنل مدیریت). */
    public function scopeMatching(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '\\%_').'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('body', 'like', $like)
                ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $like));
        });
    }

    /** تأیید توسط یک ناظر (نویسنده یا سازنده). */
    public function approveBy(User $moderator): void
    {
        $this->update([
            'status' => CommentStatus::Approved,
            'approved_by' => $moderator->getKey(),
            'approved_at' => now(),
        ]);
    }

    /** بازگرداندن به حالت «در انتظار تأیید». */
    public function markPending(): void
    {
        $this->update([
            'status' => CommentStatus::Pending,
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }

    /** خلاصه‌ی متن (بدون سه‌نقطه؛ دکمه‌ی «ادامه…» در صفحه بعد از آن می‌آید). */
    public function excerpt(int $limit = 140): string
    {
        return Str::limit($this->body, $limit, '');
    }

    /** آیا متن از خلاصه بلندتر است و دکمه‌ی «ادامه…» لازم دارد؟ */
    public function isLong(int $limit = 140): bool
    {
        return mb_strlen($this->body) > $limit;
    }

    public function wasEdited(): bool
    {
        return $this->edited_at !== null;
    }

    public function isApproved(): bool
    {
        return $this->status === CommentStatus::Approved;
    }
}
