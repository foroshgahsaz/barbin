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
use App\Support\Warehouse\InboundLineLabelStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboundLineLabelStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_carton_line_complete_when_both_halves_filled(): void
    {
        CatalogProductPacking::query()->create([
            'product_code' => '5502',
            'packing_type' => WarehousePackingType::TwoCarton,
            'small_pieces' => 31,
            'large_pieces' => 79,
        ]);

        $warehouse = Warehouse::query()->create(['code' => 'W1', 'name' => 'تست', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        $receipt = WarehouseInboundReceipt::query()->create([
            'receipt_number' => 'IN-T-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Labeling,
            'received_at' => now(),
        ]);

        $line = WarehouseInboundLine::query()->create([
            'warehouse_inbound_receipt_id' => $receipt->id,
            'product_code' => '5502',
            'quantity' => 2,
        ]);

        foreach (range(1, 2) as $i) {
            CartonUnit::query()->create([
                'serial' => "BRB-W1-S{$i}",
                'product_code' => '5502',
                'half_role' => CartonHalfRole::Small,
                'warehouse_id' => $warehouse->id,
                'warehouse_inbound_receipt_id' => $receipt->id,
                'warehouse_inbound_line_id' => $line->id,
                'received_at' => now(),
            ]);
            CartonUnit::query()->create([
                'serial' => "BRB-W1-L{$i}",
                'product_code' => '5502',
                'half_role' => CartonHalfRole::Large,
                'warehouse_id' => $warehouse->id,
                'warehouse_inbound_receipt_id' => $receipt->id,
                'warehouse_inbound_line_id' => $line->id,
                'received_at' => now(),
            ]);
        }

        $small = InboundLineLabelStatus::for($line, CartonHalfRole::Small);
        $this->assertTrue($small['complete']);
        $this->assertSame(0, $small['printed']);
        $this->assertFalse($small['print_complete']);

        CartonUnit::query()->where('half_role', CartonHalfRole::Small)->first()?->update(['label_printed_at' => now()]);
        $smallAfter = InboundLineLabelStatus::for($line->fresh(), CartonHalfRole::Small);
        $this->assertSame(1, $smallAfter['printed']);

        $this->assertTrue(InboundLineLabelStatus::for($line, CartonHalfRole::Large)['complete']);
        $this->assertTrue(InboundLineLabelStatus::allSerialsComplete($line));
    }
}