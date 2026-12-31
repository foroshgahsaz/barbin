<?php

namespace Tests\Unit;

use App\Support\JalaliDate;
use Tests\TestCase;

class JalaliDateTest extends TestCase
{
    public function test_jalali_parse_round_trips_through_format(): void
    {
        $gregorian = JalaliDate::toGregorianDateString('1403/10/11');
        $this->assertNotNull($gregorian);
        $this->assertSame('1403/10/11', JalaliDate::format($gregorian, 'Y/m/d', persianDigits: false));
    }

    public function test_parses_jalali_with_persian_digits(): void
    {
        $gregorian = JalaliDate::toGregorianDateString('۱۴۰۳/۱۰/۱۱');
        $this->assertNotNull($gregorian);
        $this->assertSame('1403/10/11', JalaliDate::format($gregorian, 'Y/m/d', persianDigits: false));
    }

    public function test_formats_with_persian_digits_by_default(): void
    {
        $formatted = JalaliDate::format(JalaliDate::toGregorianDateString('1403/10/11'), 'Y/m/d');
        $this->assertSame('۱۴۰۳/۱۰/۱۱', $formatted);
    }
}