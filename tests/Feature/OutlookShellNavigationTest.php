<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutlookShellNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_outlook_rail_and_module_folders(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::query()->where('email', 'admin@barbin.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('barbin-app-rail', false)
            ->assertSee('barbin-folder-nav', false)
            ->assertSee('بارکد انبار')
            ->assertSee('فروش')
            ->assertSee('داشبورد')
            ->assertSee('گزارش‌ها')
            ->assertSee('تنظیمات')
            ->assertSee('barbin-outlook-search-icon', false)
            ->assertSee('barbin-outlook-top-icon', false)
            ->assertSee('barbin-outlook-user', false);
    }

    public function test_warehouse_stock_page_lists_barcode_module_folders(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::query()->where('email', 'admin@barbin.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/warehouse-stock')
            ->assertOk()
            ->assertSee('barbin-folder-item', false)
            ->assertSee('موجودی انبار')
            ->assertSee('حواله ورود')
            ->assertSee('حواله خروج')
            ->assertSee('انبارها');
    }

    public function test_warehouse_list_shows_outlook_create_action(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::query()->where('email', 'admin@barbin.local')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/warehouses')
            ->assertOk()
            ->assertSee('barbin-outlook-toolbar__create', false)
            ->assertSee('ایجاد انبار')
            ->assertSee('barbin-folder-nav', false);
    }
}
