<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * شمارنده‌ی روزانه‌ی یک آهنگ. ستون day تاریخ تهران است (Y-m-d) و عمداً به Carbon تبدیل نمی‌شود
 * تا نیمه‌شب تهران روز را جابه‌جا نکند.
 */
class SongDailyStat extends Model
{
    protected $fillable = [
        'song_id',
        'day',
        'plays',
        'radio_plays',
        'downloads',
    ];

    protected function casts(): array
    {
        return [
            'plays' => 'integer',
            'radio_plays' => 'integer',
            'downloads' => 'integer',
        ];
    }

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }
}
