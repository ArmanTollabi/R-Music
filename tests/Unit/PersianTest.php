<?php

namespace Tests\Unit;

use App\Support\Persian;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class PersianTest extends TestCase
{
    public function test_digits_are_converted_to_persian(): void
    {
        $this->assertSame('۱۴۰۵/۰۹/۳۰', Persian::digits('1405/09/30'));
        $this->assertSame('', Persian::digits(null));
    }

    public function test_jalali_to_gregorian(): void
    {
        $this->assertSame('2001-03-21', Persian::jalaliToDate(1380, 1, 1));
        $this->assertSame('2021-03-20', Persian::jalaliToDate(1399, 12, 30));
    }

    public function test_nonexistent_jalali_dates_return_null(): void
    {
        $this->assertNull(Persian::jalaliToDate(1402, 12, 30)); // سال کبیسه نیست
        $this->assertNull(Persian::jalaliToDate(1400, 7, 31));  // مهر ۳۰ روز دارد
        $this->assertNull(Persian::jalaliToDate(1400, 13, 1));
        $this->assertNull(Persian::jalaliToDate(1400, 1, 0));
    }

    public function test_jalali_parts_of_a_date(): void
    {
        $this->assertSame([1380, 1, 1], Persian::jalaliParts(Carbon::parse('2001-03-21 00:00:00', 'UTC')));
        $this->assertSame([1399, 12, 30], Persian::jalaliParts(Carbon::parse('2021-03-20 00:00:00', 'UTC')));
    }
}
