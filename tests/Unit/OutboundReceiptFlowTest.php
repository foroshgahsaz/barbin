<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseOutboundLine;
use App\Models\WarehouseOutboundReceipt;
use App\Services\Warehouse\OutboundReceiptPdfGenerator;
use App\Services\Warehouse\OutboundScanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutboundReceiptFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_scan_reserves_carton_without_reducing_stock_until_finish(): void
    {
        [$receipt, $user, $unit] = $this->plannedReceipt('OUT-FLOW-1', 'SKU-1', 2);
        $this->carton($unit['warehouse'], 'SKU-1', 'S-1', CartonHalfRole::Small);
        $this->carton($unit['warehouse'], 'SKU-1', 'S-2', CartonHalfRole::Large);

        $service = app(OutboundScanService::class);
        $service->scanSerial($receipt->fresh(), 'S-1', $user);

        $reserved = CartonUnit::query()->where('serial', 'S-1')->first();
        $this->assertSame(CartonUnitStatus::InStock, $reserved->status);
        $this->assertSame($receipt->id, $reserved->warehouse_outbound_receipt_id);
        $this->assertNull($reserved->shipped_at);

        $service->removeSerial($receipt->fresh(), 'S-1', $user);
        $this->assertNull(CartonUnit::query()->where('serial', 'S-1')->value('warehouse_outbound_receipt_id'));

        $service->scanSerial($receipt->fresh(), 'S-1', $user);
        $service->scanSerial($receipt->fresh(), 'S-2', $user);

        $issued = $service->finish($receipt->fresh(), $user, 'راننده تست', '12ب345');

        $this->assertSame(WarehouseReceiptStatus::Completed, $issued->status);
        $this->assertSame(CartonUnitStatus::Shipped, CartonUnit::query()->where('serial', 'S-1')->value('status'));
        $this->assertSame(CartonUnitStatus::Shipped, CartonUnit::query()->where('serial', 'S-2')->value('status'));

        $pdf = app(OutboundReceiptPdfGenerator::class)->render($issued);
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_short_finish_is_allowed_for_planned_receipt(): void
    {
        [$receipt, $user, $ctx] = $this->plannedReceipt('OUT-FLOW-2', 'SKU-2', 3);
        $this->carton($ctx['warehouse'], 'SKU-2', 'S-SHORT', CartonHalfRole::Single);

        $service = app(OutboundScanService::class);
        $service->scanSerial($receipt->fresh(), 'S-SHORT', $user);
        $issued = $service->finish($receipt->fresh(), $user, 'راننده', '11الف111');

        $this->assertSame(WarehouseReceiptStatus::Completed, $issued->status);
        $this->assertSame(1, (int) $issued->lines()->first()->quantity_scanned);
        $this->assertSame(3, (int) $issued->lines()->first()->quantity_expected);
    }

    public function test_open_receipt_builds_lines_from_scans(): void
    {
        $warehouse = Warehouse::query()->create(['code' => 'OW', 'name' => 'باز', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();
        $receipt = WarehouseOutboundReceipt::query()->create([
            'receipt_number' => 'OUT-OPEN',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Draft,
            'lines_planned' => false,
        ]);
        $this->carton($warehouse, 'SKU-OPEN', 'OPEN-L', CartonHalfRole::Large);
        $this->carton($warehouse, 'SKU-OPEN', 'OPEN-S', CartonHalfRole::Small);

        $service = app(OutboundScanService::class);
        $service->scanSerial($receipt->fresh(), 'OPEN-L', $user);
        $service->scanSerial($receipt->fresh(), 'OPEN-S', $user);

        $line = $receipt->fresh()->lines()->first();
        $this->assertSame('SKU-OPEN', $line->product_code);
        $this->assertSame(2, (int) $line->quantity_scanned);
        $this->assertSame(2, (int) $line->quantity_expected);
    }

    public function test_planned_receipt_rejects_unlisted_product(): void
    {
        [$receipt, $user, $ctx] = $this->plannedReceipt('OUT-FLOW-3', 'SKU-3', 1);
        $this->carton($ctx['warehouse'], 'OTHER', 'OTHER-1', CartonHalfRole::Single);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('کد کالا در خطوط حواله خروج نیست');

        app(OutboundScanService::class)->scanSerial($receipt->fresh(), 'OTHER-1', $user);
    }

    /**
     * @return array{0: WarehouseOutboundReceipt, 1: User, 2: array{warehouse: Warehouse}}
     */
    private function plannedReceipt(string $number, string $code, int $expected): array
    {
        $warehouse = Warehouse::query()->create([
            'code' => substr($number, -2),
            'name' => 'انبار '.$number,
            'is_central' => true,
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $receipt = WarehouseOutboundReceipt::query()->create([
            'receipt_number' => $number,
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Draft,
            'destination' => 'مشتری',
            'lines_planned' => true,
        ]);
        WarehouseOutboundLine::query()->create([
            'warehouse_outbound_receipt_id' => $receipt->id,
            'product_code' => $code,
            'description' => 'کالای تست',
            'quantity_expected' => $expected,
        ]);

        return [$receipt, $user, ['warehouse' => $warehouse]];
    }

    private function carton(Warehouse $warehouse, string $code, string $serial, CartonHalfRole $role): void
    {
        CartonUnit::query()->create([
            'serial' => $serial,
            'product_code' => $code,
            'half_role' => $role,
            'warehouse_id' => $warehouse->id,
            'status' => CartonUnitStatus::InStock,
            'received_at' => now(),
        ]);
    }
}
