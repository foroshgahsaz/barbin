<?php

namespace Tests\Unit;

use App\Support\Filament\BarcodeWarehouseFolderNav;
use PHPUnit\Framework\TestCase;

class BarcodeWarehouseFolderNavTest extends TestCase
{
    public function test_navigation_group_constant(): void
    {
        $this->assertSame('بارکد انبار', BarcodeWarehouseFolderNav::NAVIGATION_GROUP);
    }
}