<?php

namespace App\Support\Warehouse;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
use App\Models\WarehouseInboundLine;
use App\Services\Warehouse\ProductPackingResolver;

final class InboundLineLabelStatus
{
    /**
     * @return array{role: string, applicable: bool, expected: int, actual: int, printed: int, complete: bool, print_complete: bool, label: string}
     */
    public static function for(WarehouseInboundLine $line, CartonHalfRole $role): array
    {
        $packing = app(ProductPackingResolver::class)->forProductCode($line->product_code);
        $quantity = (int) $line->quantity;
        $expected = self::expectedForRole($packing->packing_type, $role, $quantity);
        $unitsQuery = $line->cartonUnits()->where('half_role', $role);
        $actual = (clone $unitsQuery)->count();
        $printed = (clone $unitsQuery)->whereNotNull('label_printed_at')->count();

        return [
            'role' => $role->value,
            'applicable' => $expected > 0,
            'expected' => $expected,
            'actual' => $actual,
            'printed' => $printed,
            'complete' => $expected > 0 && $actual >= $expected,
            'print_complete' => $expected > 0 && $printed >= $expected,
            'label' => $role->labelFa(),
        ];
    }

    public static function allSerialsComplete(WarehouseInboundLine $line): bool
    {
        foreach (self::halvesFor($line) as $status) {
            if (! $status['complete']) {
                return false;
            }
        }

        return self::halvesFor($line) !== [];
    }

    /**
     * @return list<array{role: string, applicable: bool, expected: int, actual: int, printed: int, complete: bool, print_complete: bool, label: string}>
     */
    public static function halvesFor(WarehouseInboundLine $line): array
    {
        $halves = [];
        foreach ([CartonHalfRole::Small, CartonHalfRole::Large, CartonHalfRole::Single] as $role) {
            $status = self::for($line, $role);
            if ($status['applicable']) {
                $halves[] = $status;
            }
        }

        return $halves;
    }

    private static function expectedForRole(WarehousePackingType $packingType, CartonHalfRole $role, int $quantity): int
    {
        if ($packingType === WarehousePackingType::Single) {
            return $role === CartonHalfRole::Single ? $quantity : 0;
        }

        return match ($role) {
            CartonHalfRole::Small, CartonHalfRole::Large => $quantity,
            CartonHalfRole::Single => 0,
        };
    }
}