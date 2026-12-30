<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Analytics\DeliveryStatusPieChart;
use App\Filament\Widgets\Analytics\InventoryTimelineLineChart;
use App\Filament\Widgets\Analytics\MonthlySalesFilesBarChart;
use App\Filament\Widgets\Analytics\StockStatusDoughnutChart;
use App\Filament\Widgets\BarbinStatsWidget;
use App\Filament\Widgets\Dashboard\CartonInboundOutboundChart;
use App\Filament\Widgets\Dashboard\InboundOutboundTrendChart;
use App\Filament\Widgets\Dashboard\InboundReceiptStatusChart;
use App\Filament\Widgets\Dashboard\OutboundReceiptStatusChart;
use App\Filament\Widgets\Dashboard\TransferReceiptStatusChart;
use App\Filament\Widgets\Dashboard\WarehouseOpsOverviewStats;
use App\Filament\Widgets\Dashboard\WarehouseReceiptVolumeChart;
use App\Filament\Widgets\ExecutiveSummaryWidget;
use App\Filament\Widgets\RecentSalesFilesWidget;
use Filament\Pages\Dashboard;

class BarbinDashboard extends Dashboard
{
    protected static ?string $navigationLabel = 'داشبورد';

    protected static ?string $title = 'داشبورد عملیات';

  /**
     * @return array<class-string<\Filament\Widgets\Widget> | \Filament\Widgets\WidgetConfiguration>
     */
    public function getWidgets(): array
    {
        return [
            WarehouseOpsOverviewStats::class,
            InboundOutboundTrendChart::class,
            CartonInboundOutboundChart::class,
            InboundReceiptStatusChart::class,
            OutboundReceiptStatusChart::class,
            TransferReceiptStatusChart::class,
            WarehouseReceiptVolumeChart::class,
            InventoryTimelineLineChart::class,
            StockStatusDoughnutChart::class,
            MonthlySalesFilesBarChart::class,
            DeliveryStatusPieChart::class,
            BarbinStatsWidget::class,
            ExecutiveSummaryWidget::class,
            RecentSalesFilesWidget::class,
        ];
    }

    /**
     * @return int | string | array<string, int | string | null>
     */
    public function getColumns(): int | string | array
    {
        return ['default' => 1, 'md' => 2, 'xl' => 3];
    }
}