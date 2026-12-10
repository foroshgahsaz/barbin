<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehousePackingType;
use App\Models\CartonUnit;
use App\Models\CatalogProductPacking;
use App\Models\FinanceInventoryLine;
use App\Models\Warehouse;
use App\Services\Warehouse\OperationalStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationalStockServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_reconcile_two_carton_counts_each_half(): void
    {
        $wh = Warehouse::query()->create(['code' => 'T1', 'name' => 'تست', 'is_central' => true, 'is_active' => true]);
        CatalogProductPacking::query()->create([
            'product_code' => 'P1',
            'packing_type' => WarehousePackingType::TwoCarton,
            'small_pieces' => 31,
            'large_pieces' => 79,
            'confirmed' => true,
        ]);

        foreach (range(1, 80) as $i) {
            CartonUnit::query()->create([
                'serial' => 'T-S-'.$i,
                'product_code' => 'P1',
                'half_role' => CartonHalfRole::Small,
                'warehouse_id' => $wh->id,
                'status' => CartonUnitStatus::InStock,
                'received_at' => now(),
            ]);
            CartonUnit::query()->create([
                'serial' => 'T-L-'.$i,
                'product_code' => 'P1',
                'half_role' => CartonHalfRole::Large,
                'warehouse_id' => $wh->id,
                'status' => CartonUnitStatus::InStock,
                'received_at' => now(),
            ]);
        }

        $line = new FinanceInventoryLine([
            'product_code' => 'P1',
            'quantity' => 80,
        ]);

        $rows = app(OperationalStockService::class)->reconcileAgainstFinanceLines([$line]);
        $this->assertCount(1, $rows);
        $this->assertSame(0, $rows[0]['diff_small']);
        $this->assertSame(0, $rows[0]['diff_large']);
    }
}