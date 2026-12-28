<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\CatalogProductPacking;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseInboundLine;
use App\Models\WarehouseInboundReceipt;
use App\Services\Warehouse\CartonLabelPrintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboundCombinedPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_combined_pdf_includes_all_halves(): void
    {
        CatalogProductPacking::query()->create([
            'product_code' => '901100',
            'packing_type' => WarehousePackingType::TwoCarton,
            'small_pieces' => 31,
            'large_pieces' => 79,
        ]);

        $warehouse = Warehouse::query()->create(['code' => 'VR', 'name' => 'ورامین', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        $receipt = WarehouseInboundReceipt::query()->create([
            'receipt_number' => 'IN-CMB',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Labeling,
            'received_at' => now(),
        ]);

        $line = WarehouseInboundLine::query()->create([
            'warehouse_inbound_receipt_id' => $receipt->id,
            'product_code' => '901100',
            'quantity' => 2,
        ]);

        foreach (['BRB-VR-S1', 'BRB-VR-S2'] as $serial) {
            CartonUnit::query()->create([
                'serial' => $serial,
                'product_code' => '901100',
                'half_role' => CartonHalfRole::Small,
                'warehouse_id' => $warehouse->id,
                'warehouse_inbound_receipt_id' => $receipt->id,
                'warehouse_inbound_line_id' => $line->id,
                'received_at' => now(),
            ]);
        }
        foreach (['BRB-VR-L1', 'BRB-VR-L2'] as $serial) {
            CartonUnit::query()->create([
                'serial' => $serial,
                'product_code' => '901100',
                'half_role' => CartonHalfRole::Large,
                'warehouse_id' => $warehouse->id,
                'warehouse_inbound_receipt_id' => $receipt->id,
                'warehouse_inbound_line_id' => $line->id,
                'received_at' => now(),
            ]);
        }

        $result = app(CartonLabelPrintService::class)->downloadPdfForInboundLineCombined($line);

        $this->assertSame(4, $result['count']);
    }
}