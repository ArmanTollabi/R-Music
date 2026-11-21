<?php

namespace App\Http\Requests\Concerns;

use App\Support\Persian;
use Carbon\Carbon;

/** تبدیل فیلدهای جلالی فرم ({name}_year ، {name}_month ، {name}_day و اختیاری _hour ، _minute) به تاریخ میلادی. */
trait ReadsJalaliInput
{
    /**
     * تاریخ میلادی Y-m-d. همه خالی: null. ناقص یا نامعتبر: 'invalid' تا قانون «date» خطا بدهد.
     */
    protected function gregorianFromJalaliInput(string $name): ?string
    {
        $parts = [
            $this->input($name.'_year'),
            $this->input($name.'_month'),
            $this->input($name.'_day'),
        ];

        $filled = array_filter($parts, fn ($part) => $part !== null && $part !== '');

        if ($filled === []) {
            return null;
        }

        foreach ($parts as $part) {
            if ($part === null || $part === '' || ! ctype_digit((string) $part)) {
                return 'invalid';
            }
        }

        return Persian::jalaliToDate((int) $parts[0], (int) $parts[1], (int) $parts[2]) ?? 'invalid';
    }

    /**
     * تاریخ و ساعت جلالی (به وقت تهران) را به رشته‌ی UTC با قالب Y-m-d H:i:s تبدیل می‌کند.
     * ساعت یا دقیقه‌ی خالی صفر حساب می‌شود، مگر اینکه $requireTime روشن باشد.
     */
    protected function utcFromJalaliInput(string $name, bool $requireTime = false): ?string
    {
        $date = $this->gregorianFromJalaliInput($name);

        if ($date === null || $date === 'invalid') {
            return $date;
        }

        $hour = $this->input($name.'_hour');
        $minute = $this->input($name.'_minute');

        if ($requireTime && ($hour === null || $hour === '' || $minute === null || $minute === '')) {
            return 'invalid';
        }

        foreach ([$hour, $minute] as $part) {
            if ($part !== null && $part !== '' && ! ctype_digit((string) $part)) {
                return 'invalid';
            }
        }

        $hour = (int) $hour;
        $minute = (int) $minute;

        if ($hour > 23 || $minute > 59) {
            return 'invalid';
        }

        return Carbon::createFromFormat('Y-m-d H:i', sprintf('%s %02d:%02d', $date, $hour, $minute), Persian::TIMEZONE)
            ->utc()
            ->format('Y-m-d H:i:s');
    }
}
