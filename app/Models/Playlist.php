<?php

namespace App\Models;

use App\Enums\PlaylistVisibility;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Playlist extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'cover_path',
        'visibility',
    ];

    protected function casts(): array
    {
        return [
            'visibility' => PlaylistVisibility::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** آهنگ‌ها به ترتیب پلی‌لیست (position). */
    public function songs(): BelongsToMany
    {
        return $this->belongsToMany(Song::class, 'playlist_song')
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function likedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'playlist_likes')->withTimestamps();
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function scopePublicOnly(Builder $query): Builder
    {
        return $query->where('visibility', PlaylistVisibility::Public);
    }

    /** عمومی‌ها برای همه؛ خصوصی‌ها فقط برای صاحبشان. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('visibility', PlaylistVisibility::Public);

            if ($user !== null) {
                $q->orWhere('user_id', $user->getKey());
            }
        });
    }

    public function scopeNewest(Builder $query): Builder
    {
        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /** محبوب‌ترین: بیشترین پسند (باید withCount('likedBy') داشته باشد؛ خودش اضافه می‌کند). */
    public function scopePopular(Builder $query): Builder
    {
        return $query->withCount('likedBy')->orderByDesc('liked_by_count')->orderByDesc('id');
    }

    /** شمار آهنگ‌های منتشرشده‌ی پلی‌لیست در ستون songs_count (آهنگ پیش‌نویس شمرده نمی‌شود). */
    public function scopeWithSongsCount(Builder $query): Builder
    {
        return $query->withCount(['songs as songs_count' => fn (Builder $q) => $q->published()]);
    }

    /** فقط پلی‌لیست‌هایی که دست‌کم یک آهنگ منتشرشده دارند (پلی‌لیست خالی در صفحه‌های عمومی نمی‌آید). */
    public function scopeHasPublishedSongs(Builder $query): Builder
    {
        return $query->whereHas('songs', fn (Builder $q) => $q->published());
    }

    public function scopeTitleContains(Builder $query, string $term): Builder
    {
        return $query->where('title', 'like', '%'.addcslashes($term, '\\%_').'%');
    }

    public function isPublic(): bool
    {
        return $this->visibility === PlaylistVisibility::Public;
    }

    /** پلی‌لیست «منتشرشده» یعنی عمومی؛ برای کامنت و پسند (و همخوانی با آهنگ و آلبوم) استفاده می‌شود. */
    public function isPublished(): bool
    {
        return $this->isPublic();
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->getKey();
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }
}
