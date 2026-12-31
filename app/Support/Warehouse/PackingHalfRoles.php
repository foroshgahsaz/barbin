<?php

namespace App\Support\Warehouse;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;

final class PackingHalfRoles
{
    /**
     * @return list<CartonHalfRole>
     */
    public static function forPackingType(WarehousePackingType $packingType): array
    {
        return match ($packingType) {
            WarehousePackingType::Single => [CartonHalfRole::Single],
            WarehousePackingType::TwoCarton => [CartonHalfRole::Small, CartonHalfRole::Large],
            WarehousePackingType::ThreeCarton => [
                CartonHalfRole::Part1,
                CartonHalfRole::Part2,
                CartonHalfRole::Part3,
            ],
        };
    }

    public static function cartonsPerSet(WarehousePackingType $packingType): int
    {
        return match ($packingType) {
            WarehousePackingType::Single => 1,
            WarehousePackingType::TwoCarton => 2,
            WarehousePackingType::ThreeCarton => 3,
        };
    }
}