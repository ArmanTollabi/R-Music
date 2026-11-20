<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;
use Morilog\Jalali\Jalalian;

/**
 * ابزارهای نمایش فارسی: ارقام فارسی و تاریخ جلالی با منطقه‌ی زمانی تهران.
 * تاریخ‌ها در دیتابیس به‌صورت UTC ذخیره می‌شوند و فقط موقع نمایش تبدیل می‌شوند.
 */
final class Persian
{
    public const TIMEZONE = 'Asia/Tehran';

    private const DIGITS = [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ];

    public static function digits(string|int|float|null $value): string
    {
        return strtr((string) $value, self::DIGITS);
    }

    public static function date(?DateTimeInterface $date, string $format = 'Y/m/d'): string
    {
        if ($date === null) {
            return '';
        }

        $carbon = Carbon::instance($date)->setTimezone(self::TIMEZONE);

        return self::digits(Jalalian::fromCarbon($carbon)->format($format));
    }
}
