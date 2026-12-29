<?php

namespace Tests\Unit;

use App\Services\Warehouse\CartonLabelZplGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartonLabelZplGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_contains_zebra_commands_and_serial(): void
    {
        $zpl = app(CartonLabelZplGenerator::class)->renderSample();

        $this->assertStringContainsString('^XA', $zpl);
        $this->assertStringContainsString('^XZ', $zpl);
        $this->assertStringContainsString('N5-PCS-261212-VR-BRB', $zpl);
        $this->assertTrue(
            str_contains($zpl, 'پارس اوپال') || str_contains($zpl, '^GFA'),
            'Persian description as text or raster GFA',
        );
        $this->assertStringContainsString('^BCN', $zpl);
        $this->assertStringContainsString(',A^FD', $zpl);
        $this->assertStringContainsString('H.T', $zpl);
        $this->assertStringContainsString('^PQ1', $zpl);
        $this->assertStringContainsString('^BQN', $zpl);
        $this->assertStringContainsString('^PW', $zpl);
        $this->assertStringContainsString('^LL', $zpl);
    }

    public function test_dimensions_match_config_mm_at_203_dpi(): void
    {
        config(['barbin.zpl.dpi' => 203, 'barbin.zpl.width_mm' => 100, 'barbin.zpl.height_mm' => 60]);

        $dim = app(CartonLabelZplGenerator::class)->dimensions();

        $this->assertSame(799, $dim['width_dots']);
        $this->assertSame(480, $dim['height_dots']);
    }
}