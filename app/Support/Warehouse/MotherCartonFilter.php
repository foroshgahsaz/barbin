<?php

namespace App\Support\Warehouse;

final class MotherCartonFilter
{
    public static function isPackagingOnly(?string $productCode, ?string $description): bool
    {
        $description = (string) $description;
        if (str_contains($description, 'کارتن مادر')) {
            return true;
        }

        $code = trim((string) $productCode);
        if (in_array($code, ['002', '004', '008', '009', '010'], true)) {
            return true;
        }

        return false;
    }
}