<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * تنظیمات ساده‌ی کلید/مقدار. عمداً بدون کش: هر بار مستقیم از دیتابیس خوانده می‌شود.
 */
class Setting extends Model
{
    public const DAILY_SUGGESTIONS_COUNT = 'daily_suggestions_count';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
