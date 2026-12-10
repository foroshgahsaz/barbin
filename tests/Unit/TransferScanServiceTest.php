<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseTransferLine;
use App\Models\WarehouseTransferReceipt;
use App\Services\Warehouse\TransferScanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferScanServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_transfer_moves_unit_between_warehouses(): void
    {
        $from = Warehouse::query()->create(['code' => 'F1', 'name' => 'مبدأ', 'is_central' => true, 'is_active' => true]);
        $to = Warehouse::query()->create(['code' => 'T1', 'name' => 'مقصد', 'is_central' => false, 'is_active' => true]);
        $user = User::factory()->create();

        $receipt = WarehouseTransferReceipt::query()->create([
            'receipt_number' => 'XFR-TEST-1',
            'from_warehouse_id' => $from->id,
            'to_warehouse_id' => $to->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Draft,
        ]);

        WarehouseTransferLine::query()->create([
            'warehouse_transfer_receipt_id' => $receipt->id,
            'product_code' => 'P9',
            'quantity_expected' => 1,
        ]);

        $unit = CartonUnit::query()->create([
            'serial' => 'BRB-F1-TEST-S',
            'product_code' => 'P9',
            'half_role' => CartonHalfRole::Small,
            'warehouse_id' => $from->id,
            'status' => CartonUnitStatus::InStock,
            'received_at' => now(),
        ]);

        app(TransferScanService::class)->scanSerial($receipt->fresh('lines'), 'BRB-F1-TEST-S', $user);

        $unit->refresh();
        $this->assertSame($to->id, $unit->warehouse_id);
        $receipt->refresh();
        $this->assertSame(WarehouseReceiptStatus::Completed, $receipt->status);
    }
}