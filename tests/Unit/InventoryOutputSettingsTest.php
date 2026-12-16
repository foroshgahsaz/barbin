<?php

namespace Tests\Unit;

use App\Services\Inventory\InventoryOutputSettings;
use App\Support\SalesOutputFilter;
use App\Enums\StockMatchStatus;
use App\Models\SalesFileItem;
use Tests\TestCase;

class InventoryOutputSettingsTest extends TestCase
{
    public function test_meets_minimum_stock_respects_threshold(): void
    {
        $item = new SalesFileItem;
        $item->stock_status = StockMatchStatus::Matched;
        $item->stock_quantity = 2;

        $this->assertTrue(SalesOutputFilter::meetsMinimumStock($item, 0));
        $this->assertFalse(SalesOutputFilter::meetsMinimumStock($item, 3));
        $this->assertTrue(SalesOutputFilter::meetsMinimumStock($item, 2));
    }

    public function test_default_channel_minimums_are_zero_without_settings(): void
    {
        $this->assertSame(0, InventoryOutputSettings::pdfMinimumStock());
        $this->assertSame(0, InventoryOutputSettings::excelMinimumStock());
    }
}