<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehousePackingType;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\CatalogProductPacking;
use App\Models\InventorySnapshot;
use App\Models\InventorySnapshotItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseOutboundReceipt;
use App\Services\Warehouse\OutboundDestinationReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutboundDestinationReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_summarize_groups_shipped_cartons_by_destination_and_values_sets(): void
    {
        $warehouse = Warehouse::query()->create([
            'code' => 'W1',
            'name' => 'مرکزی',
            'is_central' => true,
            'is_active' => true,
        ]);
        $user = User::factory()->create();

        $snapshot = InventorySnapshot::query()->create([
            'uploaded_by' => $user->id,
            'original_filename' => 'stock.xlsx',
            'recorded_at' => now(),
            'import_status' => 'confirmed',
        ]);
        InventorySnapshotItem::query()->create([
            'inventory_snapshot_id' => $snapshot->id,
            'product_code' => '31',
            'description' => 'فالکن',
            'quantity' => 10,
            'purchase_price' => 1000,
        ]);
        InventorySnapshotItem::query()->create([
            'inventory_snapshot_id' => $snapshot->id,
            'product_code' => '526',
            'description' => 'تک',
            'quantity' => 10,
            'purchase_price' => 500,
        ]);

        CatalogProductPacking::query()->create([
            'product_code' => '31',
            'packing_type' => WarehousePackingType::TwoCarton,
            'small_pieces' => 31,
            'large_pieces' => 79,
            'confirmed' => true,
        ]);

        $tehran = WarehouseOutboundReceipt::query()->create([
            'receipt_number' => 'OUT-TEH',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Completed,
            'destination' => 'مشتری تهران',
            'shipped_at' => now(),
        ]);
        $isfahan = WarehouseOutboundReceipt::query()->create([
            'receipt_number' => 'OUT-ISF',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Completed,
            'destination' => 'شعبه اصفهان',
            'shipped_at' => now(),
        ]);

        $this->ship($warehouse->id, $tehran->id, 'BRB-31-S', '31', CartonHalfRole::Small);
        $this->ship($warehouse->id, $tehran->id, 'BRB-31-L', '31', CartonHalfRole::Large);
        $this->ship($warehouse->id, $isfahan->id, 'BRB-526-1', '526', CartonHalfRole::Single);
        $this->ship($warehouse->id, $isfahan->id, 'BRB-526-2', '526', CartonHalfRole::Single);

        $report = app(OutboundDestinationReportService::class)->summarize(now()->subDay(), now()->addDay());

        $this->assertSame(2, $report['totals']['destinations']);
        $this->assertSame(3, $report['totals']['sets']);
        $this->assertSame(2000.0, $report['totals']['purchase_value']);

        $byName = collect($report['destinations'])->keyBy('destination');
        $this->assertSame(1, $byName['مشتری تهران']['sets']);
        $this->assertSame(1000.0, $byName['مشتری تهران']['purchase_value']);
        $this->assertSame(2, $byName['شعبه اصفهان']['sets']);
        $this->assertSame(1000.0, $byName['شعبه اصفهان']['purchase_value']);

        $detail = app(OutboundDestinationReportService::class)->detail('مشتری تهران', now()->subDay(), now()->addDay());
        $this->assertCount(1, $detail['receipts']);
        $this->assertSame('OUT-TEH', $detail['receipts'][0]['receipt_number']);
        $this->assertSame('31', $detail['products'][0]['product_code']);
    }

    public function test_search_filters_destination_names(): void
    {
        $warehouse = Warehouse::query()->create([
            'code' => 'W1',
            'name' => 'مرکزی',
            'is_central' => true,
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $receipt = WarehouseOutboundReceipt::query()->create([
            'receipt_number' => 'OUT-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Completed,
            'destination' => 'مشتری تهران',
        ]);
        $this->ship($warehouse->id, $receipt->id, 'BRB-1', '526', CartonHalfRole::Single);

        $report = app(OutboundDestinationReportService::class)->summarize(now()->subDay(), now()->addDay(), search: 'اصفهان');

        $this->assertSame([], $report['destinations']);
    }

    private function ship(int $warehouseId, int $receiptId, string $serial, string $code, CartonHalfRole $role): void
    {
        CartonUnit::query()->create([
            'serial' => $serial,
            'product_code' => $code,
            'half_role' => $role,
            'warehouse_id' => $warehouseId,
            'status' => CartonUnitStatus::Shipped,
            'warehouse_outbound_receipt_id' => $receiptId,
            'received_at' => now()->subDay(),
            'shipped_at' => now(),
        ]);
    }
}
