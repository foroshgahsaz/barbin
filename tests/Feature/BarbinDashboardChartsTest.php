<?php

namespace Tests\Feature;

use App\Enums\WarehouseReceiptStatus;
use App\Filament\Widgets\Dashboard\InboundOutboundTrendChart;
use App\Filament\Widgets\Dashboard\WarehouseOpsOverviewStats;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseInboundReceipt;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BarbinDashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_warehouse_operation_charts_for_admin(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::query()->where('email', 'admin@barbin.local')->firstOrFail();

        $warehouse = Warehouse::query()->create(['code' => 'WH1', 'name' => 'مرکزی', 'is_central' => true, 'is_active' => true]);

        WarehouseInboundReceipt::query()->create([
            'receipt_number' => 'IN-DASH-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $admin->id,
            'status' => WarehouseReceiptStatus::Completed,
            'received_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();

        Livewire::actingAs($admin)
            ->test(WarehouseOpsOverviewStats::class)
            ->assertSee('حواله ورود')
            ->assertSee('حواله خروج');

        Livewire::actingAs($admin)
            ->test(InboundOutboundTrendChart::class)
            ->assertSuccessful();
    }
}