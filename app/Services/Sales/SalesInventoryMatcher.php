<?php

namespace App\Services\Sales;

use App\Enums\StockMatchStatus;
use App\Support\ProductCode;

class SalesInventoryMatcher
{
    /**
     * @param  array<string, float|string>  $stockMap
     * @return array{status: StockMatchStatus, quantity: ?float, notes: ?string}
     */
    public function match(string $productCode, array $stockMap, bool $hasSnapshot): array
    {
        $code = ProductCode::normalize($productCode);
        if ($code === null) {
            return [
                'status' => StockMatchStatus::NotFound,
                'quantity' => null,
                'notes' => 'کد نامعتبر',
            ];
        }

        if (! $hasSnapshot) {
            return [
                'status' => StockMatchStatus::NotFound,
                'quantity' => null,
                'notes' => 'Snapshot موجودی تأیید‌شده وجود ندارد',
            ];
        }

        $resolvedCode = null;
        $qty = null;
        foreach (ProductCode::lookupVariants($code) as $variant) {
            if (array_key_exists($variant, $stockMap)) {
                $resolvedCode = $variant;
                $qty = (float) $stockMap[$variant];
                break;
            }
        }

        if ($resolvedCode === null) {
            return [
                'status' => StockMatchStatus::NotFound,
                'quantity' => null,
                'notes' => 'کد در فایل انبار یافت نشد',
            ];
        }
        $qtyRounded = round($qty);

        if ($qtyRounded > 0) {
            return [
                'status' => StockMatchStatus::Matched,
                'quantity' => (float) $qtyRounded,
                'notes' => null,
            ];
        }

        return [
            'status' => StockMatchStatus::Zero,
            'quantity' => 0.0,
            'notes' => null,
        ];
    }
}