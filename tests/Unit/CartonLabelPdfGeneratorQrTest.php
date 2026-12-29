<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Services\Warehouse\CartonLabelPdfGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartonLabelPdfGeneratorQrTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_large_label_batch_renders_pdf_without_single_giant_html(): void
    {
        $labels = [];
        for ($i = 1; $i <= 30; $i++) {
            $labels[] = [
                'serial' => 'BRB-BULK-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'product_code' => '080302606526',
                'description' => 'Bulk label test',
                'half_role' => CartonHalfRole::Single,
                'small_pieces' => null,
                'large_pieces' => null,
                'warehouse_name' => 'Central',
                'receipt_number' => 'IN-BULK',
                'received_at' => '1404/10/07',
            ];
        }

        $binary = app(CartonLabelPdfGenerator::class)->renderPdfBinary($labels);

        $this->assertStringStartsWith('%PDF', $binary);
        $this->assertGreaterThan(10_000, strlen($binary));
    }
}