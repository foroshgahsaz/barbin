<?php

namespace App\Enums;

enum WarehousePurpose: string
{
    case Standard = 'standard';
    case Incomplete = 'incomplete';

    public function labelFa(): string
    {
        return match ($this) {
            self::Standard => 'عادی',
            self::Incomplete => 'انبار ناقصی',
        };
    }
}