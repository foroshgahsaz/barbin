<?php

namespace Tests\Unit;

use App\Support\SalesPdfPrice;
use Tests\TestCase;

class SalesPdfPriceTest extends TestCase
{
    public function test_converts_toman_to_rial_for_pdf(): void
    {
        config(['barbin.pdf.sales_price_toman_to_rial' => 10]);

        $formatted = SalesPdfPrice::formatForPdf(784_601_000.0);

        $this->assertStringContainsString('۸', $formatted);
        $this->assertSame(
            \App\Support\JalaliDate::toPersianDigits(number_format(7_846_010_000, 0, '.', ',')),
            $formatted,
        );
    }
}