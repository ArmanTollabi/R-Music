<?php

namespace App\Models;

use App\Enums\AudioQuality;
use App\Enums\PublicationState;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Album extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'title',
        'slug',
        'cover_path',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function artists(): BelongsToMany
    {
        return $this->belongsToMany(Artist::class, 'artist_album')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'album_category');
    }

    /** فایل‌های zip/rar کل آلبوم (۳۲۰ اول). */
    public function archives(): HasMany
    {
        return $this->hasMany(AlbumArchive::class)->orderByDesc('quality');
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(AlbumTrack::class)->orderBy('position')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function scopeLatestPublished(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /** فیلتر پنل مدیریت بر اساس بخشی از عنوان. */
    public function scopeTitleContains(Builder $query, string $term): Builder
    {
        return $query->where('title', 'like', '%'.addcslashes($term, '\\%_').'%');
    }

    public function artistNames(): string
    {
        return $this->artists->pluck('name')->join('، ');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function publicationState(): PublicationState
    {
        return match (true) {
            $this->published_at === null => PublicationState::Draft,
            $this->published_at->gt(now()) => PublicationState::Scheduled,
            default => PublicationState::Published,
        };
    }

    public function archiveFor(AudioQuality $quality): ?AlbumArchive
    {
        return $this->archives->firstWhere('quality', $quality);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }
}
