<?php

namespace Tests\Unit;

use App\Support\Warehouse\ZplPersianTextRaster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ZplPersianTextRasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_raster_returns_gfa_when_font_available(): void
    {
        $font = \App\Support\Warehouse\PeydaRasterFont::resolveTtfPath();
        if ($font === null) {
            $this->markTestSkipped('Peyda/DejaVu TTF for ZPL not available');
        }

        $raster = app(ZplPersianTextRaster::class)->raster('پارس اوپال تست', 400, 20, 'C', 1);

        $this->assertIsArray($raster);
        $this->assertGreaterThan(0, $raster['total_bytes']);
        $this->assertMatchesRegularExpression('/^[0-9A-F]+$/', $raster['hex']);
    }
}