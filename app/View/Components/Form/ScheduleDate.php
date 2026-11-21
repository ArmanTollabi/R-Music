<?php

namespace App\View\Components\Form;

use App\Enums\PublicationState;
use App\Support\Persian;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * انتخاب تاریخ و ساعت جلالی برای انتشار زمان‌بندی‌شده؛ فقط زمان آینده.
 * فرم پنج فیلد {name}_year ، _month ، _day ، _hour ، _minute می‌فرستد. فیلدهای ممنوع (گذشته) با
 * resources/js/modules/schedule.js غیرفعال می‌شوند، ولی اعتبارسنجی اصلی سمت سرور (SongRequest) است.
 */
class ScheduleDate extends Component
{
    /** @var list<int> */
    public array $years;

    /** @var array<int, list<int>> طول ماه‌ها به تفکیک سال، برای حذف روزهای وجودنداشته (مثل ۳۱ مهر) */
    public array $monthLengths = [];

    /** @var array{year: int, month: int, day: int, hour: int, minute: int} کمترین زمان مجاز (یک دقیقه بعد از الان، وقت تهران) */
    public array $min;

    /** @var array{year: ?string, month: ?string, day: ?string, hour: ?string, minute: ?string} */
    public array $selected;

    /** @var list<string> */
    public array $months;

    public bool $visible;

    public function __construct(
        public string $name,
        public string $label,
        public string $statusField,
        public string $status,
        public ?DateTimeInterface $value = null,
        public ?string $hint = null,
    ) {
        $minTime = Carbon::now(Persian::TIMEZONE)->addMinute();
        [$year, $month, $day] = Persian::jalaliParts($minTime);

        $this->min = [
            'year' => $year,
            'month' => $month,
            'day' => $day,
            'hour' => (int) $minTime->format('G'),
            'minute' => (int) $minTime->format('i'),
        ];

        $this->selected = $this->resolveSelected();

        $lastYear = max($year + 2, (int) ($this->selected['year'] ?? 0));
        $this->years = range($year, $lastYear);

        foreach ($this->years as $y) {
            $this->monthLengths[$y] = array_map(fn (int $m) => Persian::jalaliMonthLength($y, $m), range(1, 12));
        }

        $this->months = array_values((array) __('calendar.months'));
        $this->visible = old($statusField, $status) === PublicationState::Scheduled->value;
    }

    public function render(): View
    {
        return view('components.form.schedule-date');
    }

    private function resolveSelected(): array
    {
        $old = [];

        foreach (['year', 'month', 'day', 'hour', 'minute'] as $part) {
            $old[$part] = old($this->name.'_'.$part);
        }

        if (array_filter($old, fn ($part) => $part !== null) !== []) {
            return array_map(fn ($part) => $part === null ? null : (string) $part, $old);
        }

        if ($this->value !== null && Carbon::instance($this->value)->isFuture()) {
            [$year, $month, $day] = Persian::jalaliParts($this->value);
            $time = Carbon::instance($this->value)->setTimezone(Persian::TIMEZONE);

            return [
                'year' => (string) $year,
                'month' => (string) $month,
                'day' => (string) $day,
                'hour' => (string) (int) $time->format('G'),
                'minute' => (string) (int) $time->format('i'),
            ];
        }

        return ['year' => null, 'month' => null, 'day' => null, 'hour' => null, 'minute' => null];
    }
}
