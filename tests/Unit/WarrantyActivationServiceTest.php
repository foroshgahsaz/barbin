<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Models\CartonUnit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Warehouse\WarrantyActivationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarrantyActivationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_warranty_only_after_shipped(): void
    {
        $wh = Warehouse::query()->create(['code' => 'W1', 'name' => 'انبار', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        CartonUnit::query()->create([
            'serial' => 'BRB-W1-INSTOCK-N',
            'product_code' => 'X1',
            'half_role' => CartonHalfRole::Single,
            'warehouse_id' => $wh->id,
            'status' => CartonUnitStatus::InStock,
            'received_at' => now(),
        ]);

        $this->expectException(\InvalidArgumentException::class);
        app(WarrantyActivationService::class)->activate('BRB-W1-INSTOCK-N', $user);
    }

    public function test_warranty_activates_shipped_unit(): void
    {
        $wh = Warehouse::query()->create(['code' => 'W2', 'name' => 'انبار', 'is_central' => true, 'is_active' => true]);
        $user = User::factory()->create();

        CartonUnit::query()->create([
            'serial' => 'BRB-W2-SHIP-N',
            'product_code' => 'X1',
            'half_role' => CartonHalfRole::Single,
            'warehouse_id' => $wh->id,
            'status' => CartonUnitStatus::Shipped,
            'received_at' => now(),
            'shipped_at' => now(),
        ]);

        $result = app(WarrantyActivationService::class)->activate('BRB-W2-SHIP-N', $user, '09120000000');

        $this->assertStringStartsWith('WR-', $result['warranty_code']);
        $this->assertNotNull($result['unit']->warranty_activated_at);
    }
}