<?php

namespace App\View\Components\Form;

use App\Support\Persian;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * ورودی تاریخ جلالی با سه لیست کشویی (سال، ماه، روز).
 * فرم سه فیلد {name}_year ، {name}_month ، {name}_day می‌فرستد و FormRequest آن‌ها را به تاریخ میلادی تبدیل می‌کند.
 */
class JalaliDate extends Component
{
    /** @var list<int> */
    public array $years;

    /** @var list<string> */
    public array $months;

    /** @var list<int> */
    public array $days;

    /** @var array{year: ?string, month: ?string, day: ?string, hour: ?string, minute: ?string} */
    public array $selected;

    public function __construct(
        public string $name,
        public string $label,
        public ?DateTimeInterface $value = null,
        public bool $required = false,
        public ?string $hint = null,
        int $yearsBack = 120,
        public bool $withTime = false,
        int $yearsForward = 0,
    ) {
        [$currentYear] = Persian::jalaliParts(now());

        $this->years = range($currentYear + $yearsForward, $currentYear - $yearsBack);
        $this->months = array_values((array) __('calendar.months'));
        $this->days = range(1, 31);
        $this->selected = $this->resolveSelected();
    }

    public function render(): View
    {
        return view('components.form.jalali-date');
    }

    private function resolveSelected(): array
    {
        $old = [
            'year' => old($this->name.'_year'),
            'month' => old($this->name.'_month'),
            'day' => old($this->name.'_day'),
            'hour' => old($this->name.'_hour'),
            'minute' => old($this->name.'_minute'),
        ];

        if (array_filter($old, fn ($part) => $part !== null) !== []) {
            return array_map(fn ($part) => $part === null ? null : (string) $part, $old);
        }

        if ($this->value !== null) {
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
