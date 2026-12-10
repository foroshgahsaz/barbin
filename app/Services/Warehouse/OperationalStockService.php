<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Models\CartonUnit;
use App\Models\CatalogProductPacking;
use App\Enums\WarehousePackingType;

class OperationalStockService
{
    /**
     * @return array{product_code: string, single: int, small: int, large: int}
     */
    public function countsForProduct(string $productCode, ?int $warehouseId = null): array
    {
        $base = CartonUnit::query()
            ->where('product_code', $productCode)
            ->where('status', CartonUnitStatus::InStock);

        if ($warehouseId !== null) {
            $base->where('warehouse_id', $warehouseId);
        }

        return [
            'product_code' => $productCode,
            'single' => (clone $base)->where('half_role', CartonHalfRole::Single)->count(),
            'small' => (clone $base)->where('half_role', CartonHalfRole::Small)->count(),
            'large' => (clone $base)->where('half_role', CartonHalfRole::Large)->count(),
        ];
    }

    /**
     * @return list<array{product_code: string, finance_qty: float, operational_small: int, operational_large: int, operational_single: int, diff_small: int, diff_large: int, diff_single: int, packing_type: string}>
     */
    public function reconcileAgainstFinanceLines(iterable $financeLines): array
    {
        $rows = [];
        foreach ($financeLines as $line) {
            $code = $line->product_code;
            $financeQty = (int) round((float) $line->quantity);
            $counts = $this->countsForProduct($code);
            $packing = CatalogProductPacking::query()->where('product_code', $code)->first();
            $isTwo = $packing?->packing_type === WarehousePackingType::TwoCarton;

            if ($isTwo) {
                $rows[] = [
                    'product_code' => $code,
                    'finance_qty' => $financeQty,
                    'operational_small' => $counts['small'],
                    'operational_large' => $counts['large'],
                    'operational_single' => 0,
                    'diff_small' => $counts['small'] - $financeQty,
                    'diff_large' => $counts['large'] - $financeQty,
                    'diff_single' => 0,
                    'packing_type' => 'two_carton',
                ];
            } else {
                $rows[] = [
                    'product_code' => $code,
                    'finance_qty' => $financeQty,
                    'operational_small' => 0,
                    'operational_large' => 0,
                    'operational_single' => $counts['single'],
                    'diff_small' => 0,
                    'diff_large' => 0,
                    'diff_single' => $counts['single'] - $financeQty,
                    'packing_type' => 'single',
                ];
            }
        }

        return $rows;
    }
}