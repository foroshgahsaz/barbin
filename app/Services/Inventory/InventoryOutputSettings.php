<?php

namespace App\Services\Inventory;

use App\Models\SystemSetting;

final class InventoryOutputSettings
{
    public const GROUP = 'inventory';

    public static function pdfMinimumStock(): int
    {
        return max(0, (int) SystemSetting::getValue(self::GROUP, 'sales_pdf_min_stock', 0));
    }

    public static function excelMinimumStock(): int
    {
        return max(0, (int) SystemSetting::getValue(self::GROUP, 'sales_excel_min_stock', 0));
    }

    public static function minimumStockForChannel(string $channel): int
    {
        return $channel === 'excel'
            ? self::excelMinimumStock()
            : self::pdfMinimumStock();
    }

    public static function requiresInventorySyncForChannel(string $channel): bool
    {
        return self::minimumStockForChannel($channel) > 0;
    }

    /**
     * @param  array{sales_pdf_min_stock: int|string|null, sales_excel_min_stock: int|string|null}  $state
     */
    public static function saveFromForm(array $state): void
    {
        SystemSetting::putValue(self::GROUP, 'sales_pdf_min_stock', (string) max(0, (int) ($state['sales_pdf_min_stock'] ?? 0)));
        SystemSetting::putValue(self::GROUP, 'sales_excel_min_stock', (string) max(0, (int) ($state['sales_excel_min_stock'] ?? 0)));
    }
}