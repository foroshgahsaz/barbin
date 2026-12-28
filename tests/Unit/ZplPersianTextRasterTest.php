<?php

namespace Tests\Unit;

use App\Support\Warehouse\ZplPersianTextRaster;
use Tests\TestCase;

class ZplPersianTextRasterTest extends TestCase
{
    public function test_raster_returns_gfa_when_font_available(): void
    {
        $font = config('barbin.zpl.persian_font_path');
        if (! is_string($font) || ! is_file($font)) {
            $this->markTestSkipped('Persian ZPL font not installed at '.$font);
        }

        $raster = app(ZplPersianTextRaster::class)->raster('پارس اوپال تست', 400, 20, 'C', 1);

        $this->assertIsArray($raster);
        $this->assertGreaterThan(0, $raster['total_bytes']);
        $this->assertMatchesRegularExpression('/^[0-9A-F]+$/', $raster['hex']);
    }
}