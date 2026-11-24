<?php

namespace App\Models;

use App\Enums\AudioQuality;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AlbumTrackFile extends Model
{
    protected $fillable = [
        'album_track_id',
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

    public function track(): BelongsTo
    {
        return $this->belongsTo(AlbumTrack::class, 'album_track_id');
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function downloadName(): string
    {
        return basename($this->path);
    }
}
