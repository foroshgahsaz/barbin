<?php

namespace App\Services\Sales;

use App\Models\SalesFile;

final class SalesCustomerOutputOptions
{
    public function __construct(
        public readonly bool $showStock = false,
        public readonly bool $showPrice = true,
        public readonly bool $excludeWithoutImages = true,
    ) {}

    public static function fromPrompt(bool $showStock, bool $showPrice): self
    {
        return new self(
            showStock: $showStock,
            showPrice: $showPrice,
            excludeWithoutImages: true,
        );
    }

    public static function fromSalesFile(SalesFile $salesFile): self
    {
        $meta = $salesFile->meta ?? [];

        return new self(
            showStock: (bool) data_get($meta, 'customer_show_stock', data_get($meta, 'pdf_show_stock', false)),
            showPrice: (bool) data_get($meta, 'customer_show_price', true),
            excludeWithoutImages: true,
        );
    }

    public function applyToSalesFile(SalesFile $salesFile): void
    {
        $meta = is_array($salesFile->meta) ? $salesFile->meta : [];
        $meta['customer_show_stock'] = $this->showStock;
        $meta['customer_show_price'] = $this->showPrice;
        $meta['pdf_show_stock'] = $this->showStock;
        $salesFile->meta = $meta;
    }
}