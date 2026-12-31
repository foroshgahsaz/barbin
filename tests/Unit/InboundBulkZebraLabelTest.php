<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CatalogProductCartonContent;
use App\Models\CatalogProductCartonContentLine;
use App\Models\CatalogProductPacking;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseInboundLine;
use App\Models\WarehouseInboundReceipt;
use App\Services\Warehouse\CartonLabelPrintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboundBulkZebraLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_zpl_job_merges_multiple_lines(): void
    {
        $this->seedPackingAndContent('1111', WarehousePackingType::Single, CartonHalfRole::Single);
        $this->seedPackingAndContent('2222', WarehousePackingType::Single, CartonHalfRole::Single);

        $warehouse = Warehouse::query()->create(['code' => 'VR', 'name' => 'مرکزی', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        $receipt = WarehouseInboundReceipt::query()->create([
            'receipt_number' => 'IN-BULK-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Labeling,
            'received_at' => now(),
        ]);

        $lineA = WarehouseInboundLine::query()->create([
            'warehouse_inbound_receipt_id' => $receipt->id,
            'product_code' => '1111',
            'quantity' => 1,
        ]);
        $lineB = WarehouseInboundLine::query()->create([
            'warehouse_inbound_receipt_id' => $receipt->id,
            'product_code' => '2222',
            'quantity' => 1,
        ]);

        $service = app(CartonLabelPrintService::class);
        $service->generateSerialsForInboundLines([$lineA, $lineB], $user);

        $job = $service->prepareZplJobForInboundLines(
            [$lineA->fresh(), $lineB->fresh()],
            $user,
            ensureSerials: false,
            unprintedOnly: true,
        );

        $this->assertSame(2, $job['count']);
        $this->assertStringContainsString('^XA', $job['inline_zpl'] ?? '');
        $this->assertSame([], $job['warnings']);
    }

    private function seedPackingAndContent(string $code, WarehousePackingType $type, CartonHalfRole $role): void
    {
        CatalogProductPacking::query()->create([
            'product_code' => $code,
            'packing_type' => $type,
            'confirmed' => true,
        ]);

        $content = CatalogProductCartonContent::query()->create([
            'product_code' => $code,
            'half_role' => $role,
        ]);
        CatalogProductCartonContentLine::query()->create([
            'catalog_product_carton_content_id' => $content->id,
            'component_name' => 'قلم تست',
            'quantity' => 1,
            'sort_order' => 0,
        ]);
    }
}