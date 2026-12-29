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
}