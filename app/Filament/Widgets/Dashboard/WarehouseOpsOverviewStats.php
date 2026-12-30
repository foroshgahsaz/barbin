<?php

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\Concerns\ShowsWarehouseOpsCharts;
use App\Services\Analytics\WarehouseOperationsAnalyticsService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WarehouseOpsOverviewStats extends BaseWidget
{
    use ShowsWarehouseOpsCharts;

    protected static ?int $sort = -10;

    protected int | string | array $columnSpan = 'full';

    protected int | string | array $columns = [
        'default' => 2,
        'md' => 3,
        'xl' => 6,
    ];

    protected function getStats(): array
    {
        $s = app(WarehouseOperationsAnalyticsService::class)->summary();

        return [
            Stat::make('حواله ورود', (string) $s['inbound_total'])
                ->description('باز: '.$s['inbound_open'])
                ->color('success'),
            Stat::make('حواله خروج', (string) $s['outbound_total'])
                ->description('باز: '.$s['outbound_open'])
                ->color('warning'),
            Stat::make('انتقال انبار', (string) $s['transfer_total'])
                ->description('باز: '.$s['transfer_open'])
                ->color('info'),
            Stat::make('کارتن موجود', (string) $s['cartons_in_stock'])
                ->description('خروج ۹۰ روز: '.$s['cartons_shipped_90d']),
            Stat::make('ورودی باز', (string) $s['inbound_open'])
                ->description('در حال اسکن یا پیش‌نویس')
                ->color($s['inbound_open'] > 0 ? 'danger' : 'gray'),
            Stat::make('خروجی باز', (string) $s['outbound_open'])
                ->description('در حال اسکن یا پیش‌نویس')
                ->color($s['outbound_open'] > 0 ? 'danger' : 'gray'),
        ];
    }
}