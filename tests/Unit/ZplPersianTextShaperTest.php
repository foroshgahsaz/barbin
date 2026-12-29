<?php

namespace Tests\Unit;

use App\Support\Warehouse\ZplPersianTextShaper;
use Tests\TestCase;

class ZplPersianTextShaperTest extends TestCase
{
    public function test_shapes_persian_when_ar_php_available(): void
    {
        if (! ZplPersianTextShaper::isAvailable()) {
            $this->markTestSkipped('ar-php not installed');
        }

        $shaped = ZplPersianTextShaper::shape('پارس اوپال');
        $this->assertNotSame('پ ا ر س', $shaped);
        $this->assertStringNotContainsString('پ ا ر س', mb_substr($shaped, 0, 8));
    }
}