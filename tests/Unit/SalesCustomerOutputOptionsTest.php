<?php

namespace Tests\Unit;

use App\Models\SalesFile;
use App\Services\Sales\SalesCustomerOutputOptions;
use Tests\TestCase;

class SalesCustomerOutputOptionsTest extends TestCase
{
    public function test_persists_stock_and_price_flags_in_meta(): void
    {
        $file = new SalesFile;
        $file->meta = [];

        SalesCustomerOutputOptions::fromPrompt(true, false)->applyToSalesFile($file);

        $this->assertTrue((bool) data_get($file->meta, 'customer_show_stock'));
        $this->assertFalse((bool) data_get($file->meta, 'customer_show_price'));

        $loaded = SalesCustomerOutputOptions::fromSalesFile($file);
        $this->assertTrue($loaded->showStock);
        $this->assertFalse($loaded->showPrice);
    }
}