<?php

namespace App\Enums;

enum WarehousePackingType: string
{
    case Single = 'single';
    case TwoCarton = 'two_carton';
    case ThreeCarton = 'three_carton';

    public function labelFa(): string
    {
        return match ($this) {
            self::Single => 'تک کارتن',
            self::TwoCarton => 'دو کارتن',
            self::ThreeCarton => 'سه کارتن',
        };
    }
}