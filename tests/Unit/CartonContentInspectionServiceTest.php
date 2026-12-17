<?php

namespace Tests\Unit;

use App\Enums\CartonContentInspectionType;
use App\Enums\CartonContentStatus;
use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehousePurpose;
use App\Models\CartonUnit;
use App\Models\CatalogProductCartonContent;
use App\Models\CatalogProductCartonContentLine;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Warehouse\CartonContentInspectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartonContentInspectionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_incomplete_inspection_moves_replacement_to_incomplete_warehouse(): void
    {
        $standard = Warehouse::query()->create([
            'code' => 'WH',
            'name' => 'اصلی',
            'is_central' => true,
            'purpose' => WarehousePurpose::Standard,
            'is_active' => true,
        ]);
        $incomplete = Warehouse::query()->create([
            'code' => 'NQ',
            'name' => 'ناقصی',
            'is_central' => false,
            'purpose' => WarehousePurpose::Incomplete,
            'is_active' => true,
        ]);

        $content = CatalogProductCartonContent::query()->create([
            'product_code' => 'V5502',
            'half_role' => CartonHalfRole::Small,
        ]);
        CatalogProductCartonContentLine::query()->create([
            'catalog_product_carton_content_id' => $content->id,
            'component_name' => 'دیس',
            'quantity' => 6,
            'sort_order' => 0,
        ]);

        $user = User::factory()->create();
        $unit = CartonUnit::query()->create([
            'serial' => 'BRB-WH-OLD-S',
            'product_code' => 'V5502',
            'half_role' => CartonHalfRole::Small,
            'warehouse_id' => $standard->id,
            'status' => CartonUnitStatus::InStock,
            'content_status' => CartonContentStatus::Unchecked,
            'received_at' => now(),
        ]);

        $result = app(CartonContentInspectionService::class)->inspectAndOptionalRelabel(
            $unit->serial,
            CartonContentInspectionType::InboundRecheck,
            [
                ['component_name' => 'دیس', 'actual_quantity' => 4, 'removed_quantity' => 2],
            ],
            $user,
            true,
        );

        $this->assertSame(CartonContentStatus::Incomplete, $result['result']);
        $this->assertNotNull($result['replacement']);
        $this->assertSame($incomplete->id, $result['replacement']->warehouse_id);
        $this->assertSame(CartonContentStatus::Incomplete, $result['replacement']->content_status);

        $unit->refresh();
        $this->assertSame(CartonUnitStatus::Void, $unit->status);
        $this->assertSame($result['replacement']->id, $unit->superseded_by_carton_unit_id);
    }
}