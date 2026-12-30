<?php

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Analytics\AbstractBarbinAnalyticsChart;
use App\Filament\Widgets\Analytics\Concerns\BarbinChartStyle;
use App\Filament\Widgets\Dashboard\Concerns\ShowsWarehouseOpsCharts;
use App\Services\Analytics\WarehouseOperationsAnalyticsService;
use Filament\Support\RawJs;

class WarehouseReceiptVolumeChart extends AbstractBarbinAnalyticsChart
{
    use BarbinChartStyle;
    use ShowsWarehouseOpsCharts;

    protected static ?string $heading = 'حجم حواله به تفکیک انبار';

    protected static ?string $description = '۹۰ روز اخیر';

    protected static ?string $maxHeight = '340px';

    protected static ?int $sort = -4;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array|\Filament\Support\RawJs|null
    {
        return RawJs::make(<<<'JS'
        {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    rtl: true,
                    labels: { usePointStyle: true, padding: 12 }
                }
            },
            scales: {
                x: { beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.15)' } },
                y: { grid: { display: false } }
            }
        }
        JS);
    }

    protected function getData(): array
    {
        $rows = app(WarehouseOperationsAnalyticsService::class)->volumeByWarehouse(90, 12);
        $palette = $this->barbinPalette();

        return [
            'labels' => array_column($rows, 'warehouse'),
            'datasets' => [
                [
                    'label' => 'ورود',
                    'data' => array_column($rows, 'inbound'),
                    'backgroundColor' => $palette[1],
                    'borderRadius' => 4,
                ],
                [
                    'label' => 'خروج',
                    'data' => array_column($rows, 'outbound'),
                    'backgroundColor' => $palette[3],
                    'borderRadius' => 4,
                ],
            ],
        ];
    }
}