<?php

namespace App\View\Components\Form;

use App\Support\Persian;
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

    /** @var array{year: ?string, month: ?string, day: ?string} */
    public array $selected;

    public function __construct(
        public string $name,
        public string $label,
        public ?DateTimeInterface $value = null,
        public bool $required = false,
        public ?string $hint = null,
        int $yearsBack = 120,
    ) {
        [$currentYear] = Persian::jalaliParts(now());

        $this->years = range($currentYear, $currentYear - $yearsBack);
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
        ];

        if ($old['year'] !== null || $old['month'] !== null || $old['day'] !== null) {
            return array_map(fn ($part) => $part === null ? null : (string) $part, $old);
        }

        if ($this->value !== null) {
            [$year, $month, $day] = Persian::jalaliParts($this->value);

            return ['year' => (string) $year, 'month' => (string) $month, 'day' => (string) $day];
        }

        return ['year' => null, 'month' => null, 'day' => null];
    }
}
