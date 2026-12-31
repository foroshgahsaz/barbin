<?php

namespace App\Support\Warehouse;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
use App\Models\WarehouseInboundLine;
use App\Support\Warehouse\PackingHalfRoles;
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

    public static function hasAnySerial(WarehouseInboundLine $line): bool
    {
        return $line->cartonUnits()->exists();
    }

    /**
     * @return array{expected: int, actual: int, printed: int}
     */
    public static function totals(WarehouseInboundLine $line): array
    {
        $expected = 0;
        $actual = 0;
        $printed = 0;

        foreach (self::halvesFor($line) as $status) {
            $expected += $status['expected'];
            $actual += $status['actual'];
            $printed += $status['printed'];
        }

        return compact('expected', 'actual', 'printed');
    }

    public static function hasUnprintedLabels(WarehouseInboundLine $line): bool
    {
        $totals = self::totals($line);

        return $totals['expected'] > 0 && $totals['printed'] < $totals['expected'];
    }

    public static function summaryFa(WarehouseInboundLine $line): string
    {
        $halves = self::halvesFor($line);
        if ($halves === []) {
            return '—';
        }

        if (! self::allSerialsComplete($line)) {
            $totals = self::totals($line);

            return 'سریال '.$totals['actual'].'/'.$totals['expected'];
        }

        $totals = self::totals($line);
        if ($totals['printed'] >= $totals['expected']) {
            return 'چاپ کامل';
        }
        if ($totals['printed'] > 0) {
            return 'چاپ '.$totals['printed'].'/'.$totals['expected'];
        }

        return 'آماده چاپ Zebra';
    }

    /**
     * @return list<array{role: string, applicable: bool, expected: int, actual: int, printed: int, complete: bool, print_complete: bool, label: string}>
     */
    public static function halvesFor(WarehouseInboundLine $line): array
    {
        $halves = [];
        $packing = app(ProductPackingResolver::class)->forProductCode($line->product_code);
        foreach (PackingHalfRoles::forPackingType($packing->packing_type) as $role) {
            $halves[] = self::for($line, $role);
        }

        return $halves;
    }

    private static function expectedForRole(WarehousePackingType $packingType, CartonHalfRole $role, int $quantity): int
    {
        if (! in_array($role, PackingHalfRoles::forPackingType($packingType), true)) {
            return 0;
        }

        return $quantity;
    }
}