<?php

namespace App\Filament\Widgets\Dashboard\Concerns;

trait ShowsWarehouseOpsCharts
{
    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->can('warehouse.inbound')
            || $user->can('warehouse.outbound')
            || $user->can('warehouse.transfer')
            || $user->can('reports.warehouse_ops')
            || $user->can('reports.analytics');
    }
}