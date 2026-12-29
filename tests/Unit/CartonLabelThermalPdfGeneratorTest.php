<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Services\Warehouse\CartonLabelThermalPdfGenerator;
use Tests\TestCase;

class CartonLabelThermalPdfGeneratorTest extends TestCase
{
    public function test_renders_pdf_bytes(): void
    {
        if (! class_exists(\Mpdf\Mpdf::class)) {
            $this->markTestSkipped('mPDF not installed');
        }

        $pdf = app(CartonLabelThermalPdfGenerator::class)->renderPdfBinary([
            [
                'serial' => 'N5-PCS-261212-VR-BRB',
                'product_code' => '526',
                'description' => 'پارس اوپال تست',
                'half_role' => CartonHalfRole::Single,
                'small_pieces' => null,
                'large_pieces' => null,
                'warehouse_name' => 'انبار',
                'receipt_number' => 'IN-1',
                'received_at' => '1404/01/01',
            ],
        ]);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(500, strlen($pdf));
    }

    public function test_qr_mag_config_maps_to_smaller_mpdf_size(): void
    {
        config(['barbin.zpl.qr_mag' => 3]);

        $gen = new \ReflectionClass(CartonLabelThermalPdfGenerator::class);
        $method = $gen->getMethod('qrMpdfSize');
        $method->setAccessible(true);
        $small = $method->invoke(app(CartonLabelThermalPdfGenerator::class));

        config(['barbin.zpl.qr_mag' => 9]);
        // LabelPrintConfig caches via service — force fresh read via config merge in zplOptions when no DB
        $large = $method->invoke(app(CartonLabelThermalPdfGenerator::class));

        $this->assertLessThan($large, $small);
        $this->assertSame(0.89, $small);
        $this->assertSame(1.7, $large);
    }
}