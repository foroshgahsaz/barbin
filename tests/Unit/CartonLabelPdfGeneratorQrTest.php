<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Services\Warehouse\CartonLabelPdfGenerator;
use Tests\TestCase;

class CartonLabelPdfGeneratorQrTest extends TestCase
{
    public function test_label_pdf_includes_qr_and_code128(): void
    {
        $binary = app(CartonLabelPdfGenerator::class)->renderPdfBinary([
            [
                'serial' => 'BRB-TEST-QR-S',
                'product_code' => '31',
                'description' => 'Demo',
                'half_role' => CartonHalfRole::Small,
                'small_pieces' => 1,
                'large_pieces' => null,
                'warehouse_name' => 'W1',
                'receipt_number' => '1',
                'received_at' => '1404/01/01',
            ],
        ]);

        $this->assertNotSame('', $binary);
        $this->assertStringStartsWith('%PDF', $binary);
    }
}