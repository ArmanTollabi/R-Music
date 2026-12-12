<?php

namespace App\Models;

use App\Enums\AudioQuality;
use App\Enums\PublicationState;
use App\Models\Concerns\HasSlug;
use App\Support\Persian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Song extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'title',
        'slug',
        'lyrics',
        'cover_path',
        'meta_description',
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
        return $this->belongsToMany(Artist::class, 'artist_song')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_song');
    }

    public function files(): HasMany
    {
        return $this->hasMany(SongFile::class)->orderByDesc('quality');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function likedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'song_likes')->withTimestamps();
    }

    public function dailyStats(): HasMany
    {
        return $this->hasMany(SongDailyStat::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** آهنگ‌هایی که حداقل در یکی از این دسته‌ها هستند (برای صفحه‌ی دسته با زیردسته‌هایش). */
    public function scopeInCategories(Builder $query, iterable $categoryIds): Builder
    {
        $ids = collect($categoryIds)->all();

        return $query->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $ids));
    }

    /** فقط آهنگ‌هایی که حداقل یک فایل صوتی دارند (برای رادیو). */
    public function scopePlayable(Builder $query): Builder
    {
        return $query->published()->whereHas('files');
    }

    /** فیلتر پنل مدیریت بر اساس بخشی از عنوان. */
    public function scopeTitleContains(Builder $query, string $term): Builder
    {
        return $query->where('title', 'like', '%'.addcslashes($term, '\\%_').'%');
    }

    /** گزینه‌های مرتب‌سازی صفحه‌ی «همه‌ی آهنگ‌ها»؛ کلید در آدرس (?sort=) می‌آید. */
    public const SORTS = ['latest', 'oldest', 'title'];

    /** مرتب‌سازی با فهرست مجاز؛ مقدار ناشناخته مثل «جدیدترین» رفتار می‌کند. */
    public function scopeSorted(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'oldest' => $query->orderBy('published_at')->orderBy('id'),
            'title' => $query->orderBy('title')->orderBy('id'),
            default => $query->latestPublished(),
        };
    }

    public function scopeLatestPublished(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /** انتخاب تصادفی در هر درخواست (پیشنهادات روزانه از dailyPick استفاده می‌کند). */
    public function scopeRandomPick(Builder $query, int $count): Builder
    {
        return $query->published()->inRandomOrder()->limit($count);
    }

    /**
     * «پیشنهادات امروز»: انتخاب شبه‌تصادفی که تا آخر همان روز (به وقت تهران) ثابت می‌ماند و فردا عوض می‌شود.
     * ترتیب با (id × ضریب روز) mod عدد اول مرتب می‌شود؛ ضریب از تاریخ روز می‌آید، پس بدون کش و روی هر دیتابیسی یکسان کار می‌کند.
     * اگر در همان روز آهنگ تازه‌ای منتشر یا مخفی شود، ممکن است انتخاب‌ها کمی جابه‌جا شوند.
     */
    public function scopeDailyPick(Builder $query, int $count, ?string $day = null): Builder
    {
        $prime = 2147483647;
        $day ??= now(Persian::TIMEZONE)->format('Ymd');
        $multiplier = crc32($day) % ($prime - 1) + 1;

        $key = $query->getModel()->qualifyColumn('id');

        return $query->published()
            ->orderByRaw("({$key} * ?) % ?", [$multiplier, $prime])
            ->limit($count);
    }

    /** آهنگ‌های هم‌دسته با آهنگ داده‌شده (برای کاروسل زیر آهنگ). */
    public function scopeRelatedTo(Builder $query, Song $song): Builder
    {
        $categoryIds = $song->categories()->pluck('categories.id');

        return $query
            ->published()
            ->whereKeyNot($song->getKey())
            ->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $categoryIds))
            ->latestPublished();
    }

    /** جستجو در نام آهنگ، متن آهنگ و نام خواننده. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '\\%_').'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('title', 'like', $like)
                ->orWhere('lyrics', 'like', $like)
                ->orWhereHas('artists', fn (Builder $a) => $a->where('name', 'like', $like));
        });
    }

    /** نام خواننده‌ها با «،» (برای نمایش زیر عنوان؛ بی‌کلام: رشته‌ی خالی). */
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

    /** بی‌کلام یعنی هیچ خواننده‌ای ندارد. */
    public function isInstrumental(): bool
    {
        return $this->artists->isEmpty();
    }

    public function fileFor(AudioQuality $quality): ?SongFile
    {
        return $this->files->firstWhere('quality', $quality);
    }

    /** آدرس پخش آنلاین یک فایل این آهنگ (با پشتیبانی از Range برای جلو/عقب کردن). */
    public function streamUrl(SongFile $file): string
    {
        return route('songs.stream', [$this, $file->quality->value]);
    }

    /** فایلی که برای پخش آنلاین انتخاب می‌شود: ۳۲۰، وگرنه ۱۲۸، وگرنه هر فایل موجود. */
    public function bestFile(): ?SongFile
    {
        return $this->fileFor(AudioQuality::Kbps320) ?? $this->fileFor(AudioQuality::Kbps128) ?? $this->files->first();
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }
}
