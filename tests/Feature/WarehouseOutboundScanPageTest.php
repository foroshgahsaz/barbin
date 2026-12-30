<?php

namespace Tests\Feature;

use App\Enums\WarehouseReceiptStatus;
use App\Filament\Resources\WarehouseOutboundReceiptResource;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseOutboundLine;
use App\Models\WarehouseOutboundReceipt;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseOutboundScanPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_receipt_scan_page_renders_outbound_scan_shell(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::query()->where('email', 'admin@barbin.local')->firstOrFail();

        $warehouse = Warehouse::query()->create([
            'code' => 'VR',
            'name' => 'ورامین',
            'is_central' => true,
            'is_active' => true,
        ]);

        $receipt = WarehouseOutboundReceipt::query()->create([
            'receipt_number' => 'OUT-SCAN-UI',
            'warehouse_id' => $warehouse->id,
            'created_by' => $admin->id,
            'status' => WarehouseReceiptStatus::Draft,
            'destination' => 'مشتری تست',
            'lines_planned' => true,
        ]);

        WarehouseOutboundLine::query()->create([
            'warehouse_outbound_receipt_id' => $receipt->id,
            'product_code' => '01010002906011',
            'description' => 'کالای نمونه',
            'quantity_expected' => 1,
        ]);

        $url = WarehouseOutboundReceiptResource::getUrl('scan', ['record' => $receipt]);

        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertSee('barbin-outbound-scan', false)
            ->assertSee('اسکن بارکد کارتن')
            ->assertSee('پیشرفت خطوط')
            ->assertSee('OUT-SCAN-UI');
    }
}