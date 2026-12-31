<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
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
        $this->assertStringContainsString('BRB-VR-041028-IN0088-JLIL-N', $zpl);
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
        config(['barbin.zpl.dpi' => 203, 'barbin.zpl.width_mm' => 100, 'barbin.zpl.height_mm' => 50]);

        $dim = app(CartonLabelZplGenerator::class)->dimensions();

        $this->assertSame(799, $dim['width_dots']);
        $this->assertSame(400, $dim['height_dots']);
    }

    public function test_fifty_mm_label_scales_vertical_layout(): void
    {
        config(['barbin.zpl.dpi' => 203, 'barbin.zpl.width_mm' => 100, 'barbin.zpl.height_mm' => 50]);

        $zpl = app(CartonLabelZplGenerator::class)->renderSample();

        $this->assertStringContainsString('^LL400', $zpl);
        $this->assertStringContainsString('^FO0,144^A0N', $zpl);
        $this->assertStringContainsString('^FO20,177^GFA', $zpl);
    }

    public function test_two_carton_carton_mark_appended_near_quality_not_on_barcode(): void
    {
        app(BarcodeLabelSettingsService::class)->save(
            ['show_half_role' => true, 'show_description' => true, 'show_serial' => true],
            2,
            5,
            [],
        );

        $generator = app(CartonLabelZplGenerator::class);
        $base = $generator->samplePayload();
        $base['packing_type'] = WarehousePackingType::TwoCarton;

        $singlePayload = $base;
        $singlePayload['half_role'] = CartonHalfRole::Single;
        $singlePayload['packing_type'] = WarehousePackingType::Single;
        $singleZpl = $generator->render([$singlePayload]);

        $largeZpl = $generator->render([$base]);
        $base['half_role'] = CartonHalfRole::Small;
        $smallZpl = $generator->render([$base]);

        $this->assertStringContainsString('H.T', $singleZpl);
        $this->assertStringContainsString('H.T', $largeZpl);
        $this->assertNotSame($singleZpl, $largeZpl);
        $this->assertNotSame($largeZpl, $smallZpl);
        $barcodePos = strpos($largeZpl, '^BCN');
        $this->assertNotFalse($barcodePos);
        $this->assertFalse(
            str_contains(substr($largeZpl, 0, $barcodePos), '^GFA'),
            'Carton mark must not use Persian raster above the barcode',
        );
    }

    public function test_half_role_toggle_off_omits_carton_mark(): void
    {
        $payload = app(CartonLabelZplGenerator::class)->samplePayload();
        $payload['packing_type'] = WarehousePackingType::TwoCarton;

        app(BarcodeLabelSettingsService::class)->save(
            ['show_half_role' => false, 'show_description' => true, 'show_serial' => true],
            2,
            5,
            [],
        );
        $hidden = app(CartonLabelZplGenerator::class)->render([$payload]);

        app(BarcodeLabelSettingsService::class)->save(
            ['show_half_role' => true, 'show_description' => true, 'show_serial' => true],
            2,
            5,
            [],
        );
        $shown = app(CartonLabelZplGenerator::class)->render([$payload]);

        $this->assertNotSame($hidden, $shown);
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
        preg_match('/\^FO20,\d+\^GFA,[0-9]+,[0-9]+,[0-9]+,([0-9A-F]+)\^FS/', $zpl, $match);

        return $match[1] ?? '';
    }
}
