<?php

namespace Tests\Feature;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Models\CartonUnit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseStockPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_warehouse_stock(): void
    {
        $this->get('/admin/warehouse-stock')->assertRedirect();
    }

    public function test_admin_can_open_warehouse_stock_and_see_in_stock_carton(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $warehouse = Warehouse::query()->create([
            'code' => 'VR',
            'name' => 'ورامین',
            'is_central' => true,
            'is_active' => true,
        ]);

        CartonUnit::query()->create([
            'serial' => 'BRB-VR-STOCK-01',
            'product_code' => '526',
            'half_role' => CartonHalfRole::Large,
            'warehouse_id' => $warehouse->id,
            'status' => CartonUnitStatus::InStock,
            'received_at' => now(),
        ]);

        $admin = User::query()->where('email', 'admin@barbin.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/warehouse-stock')
            ->assertOk()
            ->assertSee('موجودی انبار')
            ->assertSee('BRB-VR-STOCK-01')
            ->assertSee('ورامین');
    }
}
