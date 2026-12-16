<?php

namespace App\Support;

use App\Enums\StockMatchStatus;
use App\Models\SalesFileItem;
use App\Services\Inventory\InventoryOutputSettings;

final class SalesOutputFilter
{
    public const CHANNEL_PDF = 'pdf';

    public const CHANNEL_EXCEL = 'excel';

    public static function minimumStockQuantity(): int
    {
        return (int) config('barbin.sales_output.min_stock_quantity', 5);
    }

    public static function includeInCustomerList(SalesFileItem $item): bool
    {
        return self::meetsMinimumStock($item, self::minimumStockQuantity());
    }

    public static function meetsMinimumStock(SalesFileItem $item, int $minimum): bool
    {
        if ($minimum <= 0) {
            return true;
        }

        if (in_array($item->stock_status, [StockMatchStatus::NotFound, StockMatchStatus::Pending], true)) {
            return false;
        }

        if ($item->stock_status === StockMatchStatus::Zero) {
            return false;
        }

        $qty = $item->stock_quantity !== null ? (float) $item->stock_quantity : null;
        if ($qty === null) {
            return false;
        }

        return $qty >= $minimum;
    }

    /**
     * @param  iterable<int, SalesFileItem>  $items
     * @return list<SalesFileItem>
     */
    public static function filterItems(iterable $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if (self::includeInCustomerList($item)) {
                $out[] = $item;
            }
        }

        return $out;
    }

    /**
     * ردیف‌های خروجی مشتری؛ در صورت تنظیم حداقل موجودی، فیلتر per کانال (pdf/excel).
     *
     * @param  iterable<int, SalesFileItem>  $items
     * @return array{items: list<SalesFileItem>, used_fallback: bool}
     */
    public static function resolveForOutput(iterable $items, string $channel = self::CHANNEL_PDF): array
    {
        $all = [];
        foreach ($items as $item) {
            $all[] = $item;
        }

        if ($all === []) {
            return ['items' => [], 'used_fallback' => false];
        }

        $min = InventoryOutputSettings::minimumStockForChannel($channel);
        if ($min > 0) {
            $all = array_values(array_filter(
                $all,
                fn (SalesFileItem $item) => self::meetsMinimumStock($item, $min),
            ));
        }

        if ($all === []) {
            return ['items' => [], 'used_fallback' => false];
        }

        usort($all, fn (SalesFileItem $a, SalesFileItem $b) => $a->row_number <=> $b->row_number);

        return ['items' => $all, 'used_fallback' => false];
    }
}