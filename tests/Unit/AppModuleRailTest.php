<?php

namespace Tests\Unit;

use App\Support\Filament\AppModuleRail;
use PHPUnit\Framework\TestCase;

class AppModuleRailTest extends TestCase
{
    public function test_module_order_includes_barcode_warehouse(): void
    {
        $this->assertContains('بارکد انبار', AppModuleRail::MODULE_ORDER);
    }

    public function test_icon_for_sales_module(): void
    {
        $this->assertSame('heroicon-o-shopping-bag', AppModuleRail::iconFor('فروش'));
    }
}