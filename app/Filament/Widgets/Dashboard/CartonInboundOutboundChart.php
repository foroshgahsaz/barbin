<?php

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Analytics\AbstractBarbinAnalyticsChart;
use App\Filament\Widgets\Analytics\Concerns\BarbinChartStyle;
use App\Filament\Widgets\Dashboard\Concerns\ShowsWarehouseOpsCharts;
use App\Services\Analytics\WarehouseOperationsAnalyticsService;

class CartonInboundOutboundChart extends AbstractBarbinAnalyticsChart
{
    use BarbinChartStyle;
    use ShowsWarehouseOpsCharts;

    protected static ?string $heading = 'جریان کارتن — ورود و خروج روزانه';

    protected static ?string $description = '۳۰ روز اخیر';

    protected static ?string $maxHeight = '300px';

    protected static ?int $sort = -8;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array|\Filament\Support\RawJs|null
    {
        return $this->chartOptions();
    }

    protected function getData(): array
    {
        $rows = app(WarehouseOperationsAnalyticsService::class)->cartonFlowPerDay(30);
        $borders = $this->barbinBorderPalette();

        return [
            'labels' => array_column($rows, 'day'),
            'datasets' => [
                [
                    'label' => 'ورود کارتن',
                    'data' => array_column($rows, 'received'),
                    'borderColor' => $borders[1],
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'خروج کارتن',
                    'data' => array_column($rows, 'shipped'),
                    'borderColor' => $borders[3],
                    'backgroundColor' => 'rgba(239, 68, 68, 0.08)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
        ];
    }
}