<?php

namespace Tests\Unit;

use App\Enums\WarehouseReceiptStatus;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseInboundReceipt;
use App\Models\WarehouseOutboundReceipt;
use App\Services\Analytics\WarehouseOperationsAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseOperationsAnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_counts_open_receipts(): void
    {
        $warehouse = Warehouse::query()->create(['code' => 'WH1', 'name' => 'مرکزی', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        WarehouseInboundReceipt::query()->create([
            'receipt_number' => 'IN-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Labeling,
            'received_at' => now(),
        ]);
        WarehouseInboundReceipt::query()->create([
            'receipt_number' => 'IN-2',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Completed,
            'received_at' => now(),
        ]);
        WarehouseOutboundReceipt::query()->create([
            'receipt_number' => 'OUT-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Draft,
        ]);

        $summary = app(WarehouseOperationsAnalyticsService::class)->summary();

        $this->assertSame(2, $summary['inbound_total']);
        $this->assertSame(1, $summary['inbound_open']);
        $this->assertSame(1, $summary['outbound_total']);
        $this->assertSame(1, $summary['outbound_open']);
    }

    public function test_status_breakdown_uses_persian_labels(): void
    {
        $warehouse = Warehouse::query()->create(['code' => 'WH1', 'name' => 'مرکزی', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        WarehouseInboundReceipt::query()->create([
            'receipt_number' => 'IN-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Completed,
            'received_at' => now(),
        ]);

        $breakdown = app(WarehouseOperationsAnalyticsService::class)->inboundStatusBreakdown();

        $this->assertContains('صادر شده', $breakdown['labels']);
        $this->assertSame([1], $breakdown['counts']);
    }

    public function test_volume_by_warehouse_includes_joined_warehouse_name(): void
    {
        $warehouse = Warehouse::query()->create(['code' => 'WH1', 'name' => 'مرکزی', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        WarehouseInboundReceipt::query()->create([
            'receipt_number' => 'IN-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Completed,
            'received_at' => now(),
        ]);

        $rows = app(WarehouseOperationsAnalyticsService::class)->volumeByWarehouse(90, 5);

        $this->assertCount(1, $rows);
        $this->assertSame('مرکزی', $rows[0]['warehouse']);
        $this->assertSame(1, $rows[0]['inbound']);
    }
}