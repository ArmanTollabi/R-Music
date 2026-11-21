<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;
use Morilog\Jalali\CalendarUtils;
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

    /**
     * سال، ماه و روز جلالی یک تاریخ (به وقت تهران): [سال, ماه, روز].
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public static function jalaliParts(DateTimeInterface $date): array
    {
        $carbon = Carbon::instance($date)->setTimezone(self::TIMEZONE);

        [$year, $month, $day] = CalendarUtils::toJalali(
            (int) $carbon->format('Y'),
            (int) $carbon->format('n'),
            (int) $carbon->format('j'),
        );

        return [(int) $year, (int) $month, (int) $day];
    }

    /**
     * تاریخ جلالی را به تاریخ میلادی Y-m-d تبدیل می‌کند؛ اگر تاریخ وجود نداشته باشد null.
     * (مثلاً ۳۰ اسفند در سال کبیسه‌نشده یا ماه ۱۳.)
     */
    public static function jalaliToDate(int $year, int $month, int $day): ?string
    {
        if ($year < 1 || $month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return null;
        }

        [$gy, $gm, $gd] = CalendarUtils::toGregorian($year, $month, $day);

        // رفت‌وبرگشت: اگر تاریخ نامعتبر باشد (مثل ۳۱ شهریور) نتیجه‌ی برگشتی فرق می‌کند.
        if (CalendarUtils::toJalali($gy, $gm, $gd) !== [$year, $month, $day]) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }

    /** حجم فایل بر حسب مگابایت با یک رقم اعشار و ارقام فارسی (مثل ۸٫۲). */
    public static function megabytes(?int $bytes): string
    {
        if ($bytes === null) {
            return '';
        }

        return str_replace('.', '٫', self::digits(number_format($bytes / 1048576, 1, '.', '')));
    }

    /** تعداد روزهای یک ماه جلالی (۳۱، ۳۰ یا ۲۹؛ اسفند کبیسه ۳۰). */
    public static function jalaliMonthLength(int $year, int $month): int
    {
        foreach ([31, 30, 29] as $days) {
            if (self::jalaliToDate($year, $month, $days) !== null) {
                return $days;
            }
        }

        return 29;
    }
}
