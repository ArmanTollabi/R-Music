<?php

namespace App\Models;

use App\Enums\AudioQuality;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** یک آهنگ تکی از آلبوم (برای دانلود جداگانه). */
class AlbumTrack extends Model
{
    protected $fillable = [
        'album_id',
        'title',
        'position',
    ];

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(AlbumTrackFile::class)->orderByDesc('quality');
    }

    public function fileFor(AudioQuality $quality): ?AlbumTrackFile
    {
        return $this->files->firstWhere('quality', $quality);
    }
}
