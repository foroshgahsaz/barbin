<?php

namespace App\Services\Pdf;

use App\Models\SalesFile;

final class SalesPdfOptions
{
    public function __construct(
        public readonly bool $showStock = false,
        public readonly bool $excludeWithoutImages = true,
    ) {}

    public static function forCustomerPrompt(bool $showStock): self
    {
        return new self(showStock: $showStock, excludeWithoutImages: true);
    }

    public static function fromSalesFile(SalesFile $salesFile): self
    {
        return new self(
            showStock: (bool) data_get($salesFile->meta, 'pdf_show_stock', false),
            excludeWithoutImages: true,
        );
    }

    public function applyToSalesFile(SalesFile $salesFile): void
    {
        $meta = is_array($salesFile->meta) ? $salesFile->meta : [];
        $meta['pdf_show_stock'] = $this->showStock;
        $salesFile->meta = $meta;
    }
}