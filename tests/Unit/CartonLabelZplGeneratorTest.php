<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Services\Warehouse\BarcodeLabelSettingsService;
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

    public function test_two_carton_label_raster_differs_for_large_and_small(): void
    {
        $generator = app(CartonLabelZplGenerator::class);
        $base = $generator->samplePayload();
        $base['half_role'] = CartonHalfRole::Single;

        $single = $this->descriptionRaster($generator->render([$base]));

        $base['half_role'] = CartonHalfRole::Large;
        $large = $this->descriptionRaster($generator->render([$base]));

        $base['half_role'] = CartonHalfRole::Small;
        $small = $this->descriptionRaster($generator->render([$base]));

        $this->assertNotSame('', $large);
        $this->assertNotSame($single, $large);
        $this->assertNotSame($large, $small);
    }

    public function test_half_role_toggle_off_omits_carton_mark(): void
    {
        app(BarcodeLabelSettingsService::class)->save(
            ['show_half_role' => false, 'show_description' => true, 'show_serial' => true],
            2,
            5,
            [],
        );

        $generator = app(CartonLabelZplGenerator::class);
        $payload = $generator->samplePayload();
        $payload['half_role'] = CartonHalfRole::Large;
        $withRoleHidden = $this->descriptionRaster($generator->render([$payload]));

        $payload['half_role'] = CartonHalfRole::Single;
        $single = $this->descriptionRaster($generator->render([$payload]));

        $this->assertSame($single, $withRoleHidden);
    }

    public function test_larger_description_font_changes_the_title_raster(): void
    {
        $generator = app(CartonLabelZplGenerator::class);
        $default = $this->descriptionRaster($generator->renderSample());

        app(BarcodeLabelSettingsService::class)->save(
            ['show_description' => true, 'show_serial' => true, 'show_half_role' => true],
            2,
            5,
            ['description_font_size' => 44],
        );

        $larger = $this->descriptionRaster(app(CartonLabelZplGenerator::class)->renderSample());

        $this->assertNotSame($default, $larger);
    }

    private function descriptionRaster(string $zpl): string
    {
        preg_match('/\^FO20,212\^GFA,[0-9]+,[0-9]+,[0-9]+,([0-9A-F]+)\^FS/', $zpl, $match);

        return $match[1] ?? '';
    }
}
