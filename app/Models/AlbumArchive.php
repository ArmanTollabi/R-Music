<?php

namespace App\Models;

use App\Enums\AudioQuality;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** فایل zip/rar کل آلبوم در یک کیفیت. */
class AlbumArchive extends Model
{
    protected $fillable = [
        'album_id',
        'quality',
        'path',
        'size_bytes',
    ];

    protected function casts(): array
    {
        return [
            'quality' => AudioQuality::class,
        ];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    /** نام فایل برای دانلود (همان نام اصلی آپلودشده). */
    public function downloadName(): string
    {
        return basename($this->path);
    }
}
