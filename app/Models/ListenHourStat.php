<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * شمارنده‌ی پخش در یک ساعت از یک روز (به وقت تهران). سراسری است و به آهنگ یا کاربر وصل نیست.
 */
class ListenHourStat extends Model
{
    protected $fillable = [
        'day',
        'hour',
        'plays',
        'radio_plays',
    ];

    protected function casts(): array
    {
        return [
            'hour' => 'integer',
            'plays' => 'integer',
            'radio_plays' => 'integer',
        ];
    }
}
