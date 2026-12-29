<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Services\Warehouse\CartonLabelThermalPdfGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartonLabelThermalPdfGeneratorTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_each_label_is_drawn_on_its_own_page(): void
    {
        $label = [
            'serial' => 'BRB-VR-261228-JLIL-N',
            'product_code' => '526',
            'description' => 'لورین کوئین تست',
            'warehouse_name' => 'انبار',
            'receipt_number' => 'IN-1',
            'received_at' => '1404/01/01',
        ];

        $pdf = app(CartonLabelThermalPdfGenerator::class)->renderPdfBinary([
            $label,
            ['serial' => 'BRB-VR-261228-JLIL-S'] + $label,
        ]);

        // هر چیزی که پیش از باز شدن صفحهٔ اول رسم شود، قبل از هدر PDF می‌افتد و چاپ نمی‌شود.
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(2, preg_match_all('/\/Type \/Page\b/', $pdf));
    }

    public function test_qr_mag_config_scales_qr_side(): void
    {
        config(['barbin.zpl.qr_mag' => 3]);

        $ref = new \ReflectionClass(CartonLabelThermalPdfGenerator::class);
        $method = $ref->getMethod('qrMagScale');
        $method->setAccessible(true);
        $small = $method->invoke(app(CartonLabelThermalPdfGenerator::class));

        config(['barbin.zpl.qr_mag' => 9]);
        $large = $method->invoke(app(CartonLabelThermalPdfGenerator::class));

        $this->assertLessThan($large, $small);
        $this->assertEqualsWithDelta(3 / 7, $small, 0.01);
        $this->assertEqualsWithDelta(9 / 7, $large, 0.01);
    }
}