<?php

namespace App\Models;

use App\Enums\AudioQuality;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SongFile extends Model
{
    protected $fillable = [
        'song_id',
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

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
