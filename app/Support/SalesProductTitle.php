<?php

namespace App\Support;

final class SalesProductTitle
{
    /**
     * عنوان خانواده بدون «NNNپارچه» و «NNنفره».
     */
    public static function family(string $description): string
    {
        $text = self::normalizeDigits(trim($description));
        $text = preg_replace('/\d+پارچه\s*/u', '', $text) ?? '';
        $text = preg_replace('/\d+نفره\s*/u', '', $text) ?? '';
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';
        $text = trim($text);

        return $text !== '' ? $text : trim($description);
    }

    /**
     * @return array{pieces: string, persons: string}
     */
    public static function variantLabels(string $description): array
    {
        $text = self::normalizeDigits(trim($description));

        $pieces = '—';
        if (preg_match('/(\d+)پارچه/u', $text, $m)) {
            $pieces = JalaliDate::toPersianDigits($m[1]);
        }

        $persons = '—';
        if (preg_match('/(\d+)نفره/u', $text, $m)) {
            $persons = JalaliDate::toPersianDigits($m[1]);
        }

        return ['pieces' => $pieces, 'persons' => $persons];
    }

    private static function normalizeDigits(string $value): string
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $latin = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        return str_replace($persian, $latin, $value);
    }
}
