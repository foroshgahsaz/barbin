<?php

namespace App\Support;

use App\Enums\StockMatchStatus;
use App\Models\SalesFileItem;

final class SalesOutputFilter
{
    public static function minimumStockQuantity(): int
    {
        return (int) config('barbin.sales_output.min_stock_quantity', 5);
    }

    public static function includeInCustomerList(SalesFileItem $item): bool
    {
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

        return $qty >= self::minimumStockQuantity();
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
     * خروجی مشتری؛ اگر فیلتر خالی شد ولی ردیف فروش داریم، همه ردیف‌ها (برای جلوگیری از PDF/Excel خالی).
     *
     * @param  iterable<int, SalesFileItem>  $items
     * @return array{items: list<SalesFileItem>, used_fallback: bool}
     */
    public static function resolveForOutput(iterable $items): array
    {
        $filtered = self::filterItems($items);
        if ($filtered !== []) {
            return ['items' => $filtered, 'used_fallback' => false];
        }

        $all = [];
        foreach ($items as $item) {
            $all[] = $item;
        }

        if ($all === []) {
            return ['items' => [], 'used_fallback' => false];
        }

        if (! config('barbin.sales_output.fallback_when_filter_empty', true)) {
            return ['items' => [], 'used_fallback' => false];
        }

        return ['items' => $all, 'used_fallback' => true];
    }
}