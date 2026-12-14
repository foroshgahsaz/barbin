<?php

namespace Tests\Unit;

use App\Models\SalesFile;
use App\Services\Pdf\SalesPdfOptions;
use Tests\TestCase;

class SalesPdfOptionsTest extends TestCase
{
    public function test_stores_show_stock_in_meta(): void
    {
        $file = new SalesFile;
        $file->meta = [];

        SalesPdfOptions::forCustomerPrompt(true)->applyToSalesFile($file);

        $this->assertTrue((bool) data_get($file->meta, 'pdf_show_stock'));
        $this->assertTrue(SalesPdfOptions::fromSalesFile($file)->showStock);
    }
}