<?php

namespace App\Support;

use App\Models\SalesFileItem;

final class SalesPdfPrice
{
    /**
     * قیمت در فایل فروش به تومان است؛ در PDF به ریال نمایش داده می‌شود.
     */
    public static function rialFactor(): int
    {
        return max(1, (int) config('barbin.pdf.sales_price_toman_to_rial', 10));
    }

    public static function formatForPdf(?float $priceToman): string
    {
        if ($priceToman === null) {
            return '—';
        }

        $rial = $priceToman * self::rialFactor();

        return JalaliDate::toPersianDigits(number_format($rial, 0, '.', ','));
    }

    public static function formatItemForPdf(SalesFileItem $item): string
    {
        return self::formatForPdf(
            $item->price !== null ? (float) $item->price : null,
        );
    }
}