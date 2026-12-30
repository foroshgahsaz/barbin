<?php

namespace Tests\Unit;

use App\Enums\CartonContentStatus;
use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseOutboundLine;
use App\Models\WarehouseOutboundReceipt;
use App\Services\Warehouse\OutboundScanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutboundIncompleteCartonTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocks_incomplete_carton_without_manager_approval(): void
    {
        $warehouse = Warehouse::query()->create(['code' => 'W1', 'name' => 'تست', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        $receipt = WarehouseOutboundReceipt::query()->create([
            'receipt_number' => 'OUT-T-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Draft,
            'lines_planned' => true,
        ]);

        WarehouseOutboundLine::query()->create([
            'warehouse_outbound_receipt_id' => $receipt->id,
            'product_code' => 'P1',
            'quantity_expected' => 1,
        ]);

        CartonUnit::query()->create([
            'serial' => 'BRB-W1-INC',
            'product_code' => 'P1',
            'half_role' => CartonHalfRole::Single,
            'warehouse_id' => $warehouse->id,
            'status' => CartonUnitStatus::InStock,
            'content_status' => CartonContentStatus::Incomplete,
            'received_at' => now(),
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('کارتن ناقص');

        app(OutboundScanService::class)->scanSerial($receipt->fresh('lines'), 'BRB-W1-INC', $user);
    }

    public function test_allows_incomplete_carton_when_manager_approved(): void
    {
        $warehouse = Warehouse::query()->create(['code' => 'W2', 'name' => 'تست۲', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        $receipt = WarehouseOutboundReceipt::query()->create([
            'receipt_number' => 'OUT-T-2',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Draft,
            'lines_planned' => true,
            'incomplete_outbound_approved_at' => now(),
            'incomplete_outbound_approved_by' => $user->id,
        ]);

        WarehouseOutboundLine::query()->create([
            'warehouse_outbound_receipt_id' => $receipt->id,
            'product_code' => 'P1',
            'quantity_expected' => 1,
        ]);

        CartonUnit::query()->create([
            'serial' => 'BRB-W2-INC',
            'product_code' => 'P1',
            'half_role' => CartonHalfRole::Single,
            'warehouse_id' => $warehouse->id,
            'status' => CartonUnitStatus::InStock,
            'content_status' => CartonContentStatus::Incomplete,
            'received_at' => now(),
        ]);

        app(OutboundScanService::class)->scanSerial($receipt->fresh('lines'), 'BRB-W2-INC', $user);

        $unit = CartonUnit::query()->where('serial', 'BRB-W2-INC')->first();
        $this->assertSame(CartonUnitStatus::InStock, $unit->status);
        $this->assertSame($receipt->id, $unit->warehouse_outbound_receipt_id);
    }
}
