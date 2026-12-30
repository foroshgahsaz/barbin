<?php

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Analytics\AbstractBarbinAnalyticsChart;
use App\Filament\Widgets\Analytics\Concerns\BarbinChartStyle;
use App\Filament\Widgets\Dashboard\Concerns\ShowsWarehouseOpsCharts;
use App\Services\Analytics\WarehouseOperationsAnalyticsService;

class InboundOutboundTrendChart extends AbstractBarbinAnalyticsChart
{
    use BarbinChartStyle;
    use ShowsWarehouseOpsCharts;

    protected static ?string $heading = 'روند حواله ورود، خروج و انتقال';

    protected static ?string $maxHeight = '320px';

    protected static ?int $sort = -9;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array|\Filament\Support\RawJs|null
    {
        return $this->chartOptions();
    }

    protected function getData(): array
    {
        $rows = app(WarehouseOperationsAnalyticsService::class)->receiptVolumePerMonth(8);
        $palette = $this->barbinPalette();

        return [
            'labels' => array_column($rows, 'month'),
            'datasets' => [
                [
                    'label' => 'حواله ورود',
                    'data' => array_column($rows, 'inbound'),
                    'backgroundColor' => $palette[1],
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'حواله خروج',
                    'data' => array_column($rows, 'outbound'),
                    'backgroundColor' => $palette[3],
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'انتقال',
                    'data' => array_column($rows, 'transfer'),
                    'backgroundColor' => $palette[2],
                    'borderRadius' => 6,
                ],
            ],
        ];
    }
}