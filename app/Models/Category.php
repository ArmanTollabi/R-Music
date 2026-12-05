<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'cover_path',
        'meta_description',
    ];

    public function slugSourceColumn(): string
    {
        return 'name';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function songs(): BelongsToMany
    {
        return $this->belongsToMany(Song::class, 'category_song');
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeAlphabetical(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    /**
     * فقط دسته‌هایی که آهنگ منتشرشده دارند، به ترتیب تازه‌ترین آهنگ منتشرشده.
     * برای بخش «۵ دسته‌ی اخیر» صفحه‌ی اصلی. بدون GROUP BY تا با ONLY_FULL_GROUP_BY در MySQL هم کار کند.
     */
    public function scopeWithPublishedSongsByRecent(Builder $query): Builder
    {
        $latest = Song::query()
            ->published()
            ->join('category_song', 'category_song.song_id', '=', 'songs.id')
            ->whereColumn('category_song.category_id', 'categories.id')
            ->selectRaw('MAX(songs.published_at)');

        return $query
            ->select('categories.*')
            ->selectSub($latest, 'latest_published_at')
            ->whereHas('songs', fn (Builder $q) => $q->published())
            ->orderByDesc('latest_published_at');
    }

    /**
     * تازه‌ترین آهنگ‌های منتشرشده‌ی هر دسته را روی رابطه‌ی «latestSongs» می‌گذارد.
     * به‌جای دو کوئری برای هر دسته، کل کار با سه کوئری انجام می‌شود (رتبه‌بندی با ROW_NUMBER، آهنگ‌ها، خواننده‌ها).
     *
     * @param  Collection<int, Category>  $categories
     */
    public static function loadLatestSongs(Collection $categories, int $limit): void
    {
        if ($categories->isEmpty()) {
            return;
        }

        $ranked = Song::query()
            ->published()
            ->join('category_song', 'category_song.song_id', '=', 'songs.id')
            ->whereIn('category_song.category_id', $categories->modelKeys())
            ->selectRaw('category_song.category_id as category_id, songs.id as song_id, ROW_NUMBER() OVER (PARTITION BY category_song.category_id ORDER BY songs.published_at DESC, songs.id DESC) as rn');

        $rows = DB::query()
            ->fromSub($ranked, 'ranked')
            ->where('rn', '<=', $limit)
            ->orderBy('category_id')
            ->orderBy('rn')
            ->get(['category_id', 'song_id']);

        $songs = Song::query()->whereIn('id', $rows->pluck('song_id')->unique()->all())->with('artists')->get()->keyBy('id');

        foreach ($categories as $category) {
            $category->setRelation('latestSongs', new Collection(
                $rows->where('category_id', $category->getKey())->map(fn ($row) => $songs->get($row->song_id))->filter()->values()->all(),
            ));
        }
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }
}
