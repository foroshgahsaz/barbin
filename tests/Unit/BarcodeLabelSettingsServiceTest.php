<?php

namespace Tests\Unit;

use App\Models\BarcodeLabelSetting;
use App\Services\Warehouse\BarcodeLabelSettingsService;
use App\Support\Warehouse\LabelPrintConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodeLabelSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_zpl_options_fall_back_to_config_when_no_row(): void
    {
        config([
            'barbin.zpl.width_mm' => 90,
            'barbin.zpl.quality_line' => 'TEST GRADE',
        ]);

        $opts = app(BarcodeLabelSettingsService::class)->zplOptions();

        $this->assertSame(90.0, $opts['width_mm']);
        $this->assertSame('TEST GRADE', $opts['quality_line']);
    }

    public function test_save_persists_zpl_and_label_print_config_reads_it(): void
    {
        $svc = app(BarcodeLabelSettingsService::class);

        $svc->save(
            ['show_serial' => true, 'zpl_printer_name' => 'GK'],
            3,
            4,
            [
                'width_mm' => 100,
                'height_mm' => 50,
                'dpi' => 203,
                'qr_mag' => 8,
                'persian_raster_font' => 'peyda',
                'quality_line' => 'H.T  GRADE B',
                'description_font_size' => 40,
                'warranty_font_size' => 22,
            ],
        );

        $row = BarcodeLabelSetting::query()->first();
        $this->assertNotNull($row);
        $this->assertSame(3, $row->cols);
        $this->assertSame(8, $row->zpl['qr_mag']);
        $this->assertSame('peyda', $row->zpl['persian_raster_font']);

        $this->assertSame(8, LabelPrintConfig::int('qr_mag'));
        $this->assertSame('H.T  GRADE B', LabelPrintConfig::string('quality_line'));
        $this->assertSame(40, LabelPrintConfig::int('description_font_size'));
        $this->assertSame(22, LabelPrintConfig::int('warranty_font_size'));
    }

    public function test_font_sizes_are_clamped(): void
    {
        app(BarcodeLabelSettingsService::class)->save(
            ['show_serial' => true],
            2,
            5,
            ['description_font_size' => 90, 'warranty_font_size' => 4],
        );

        $this->assertSame(48, LabelPrintConfig::int('description_font_size'));
        $this->assertSame(16, LabelPrintConfig::int('warranty_font_size'));
    }
}
