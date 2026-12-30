<?php

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Analytics\AbstractBarbinAnalyticsChart;
use App\Filament\Widgets\Analytics\Concerns\BarbinChartStyle;
use App\Filament\Widgets\Dashboard\Concerns\ShowsWarehouseOpsCharts;
use App\Services\Analytics\WarehouseOperationsAnalyticsService;
use Filament\Support\RawJs;

class OutboundReceiptStatusChart extends AbstractBarbinAnalyticsChart
{
    use BarbinChartStyle;
    use ShowsWarehouseOpsCharts;

    protected static ?string $heading = 'وضعیت حواله خروج';

    protected static ?string $maxHeight = '280px';

    protected static ?int $sort = -6;

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array|\Filament\Support\RawJs|null
    {
        return RawJs::make(<<<'JS'
        {
            cutout: '58%',
            plugins: { legend: { position: 'bottom', rtl: true, labels: { usePointStyle: true, padding: 12 } } }
        }
        JS);
    }

    protected function getData(): array
    {
        $breakdown = app(WarehouseOperationsAnalyticsService::class)->outboundStatusBreakdown();
        $palette = $this->barbinPalette();

        return [
            'labels' => $breakdown['labels'],
            'datasets' => [[
                'data' => $breakdown['counts'],
                'backgroundColor' => array_slice($palette, 0, count($breakdown['counts'])),
                'borderWidth' => 0,
            ]],
        ];
    }
}