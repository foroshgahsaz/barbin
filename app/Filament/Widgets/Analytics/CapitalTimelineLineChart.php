<?php

namespace App\Filament\Widgets\Analytics;

use App\Filament\Widgets\Analytics\Concerns\BarbinChartStyle;
use App\Services\Analytics\WarehouseAnalyticsService;

class CapitalTimelineLineChart extends AbstractBarbinAnalyticsChart
{
    use BarbinChartStyle;

    protected static ?string $heading = 'روند سرمایه خوابیده — خطی';

    protected static ?string $description = 'جمع قیمت خرید × موجودی در هر Snapshot';

    protected static ?string $maxHeight = '320px';

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array|\Filament\Support\RawJs|null
    {
        return $this->rialChartOptions();
    }

    protected function getData(): array
    {
        $timeline = app(WarehouseAnalyticsService::class)->capitalTimeline(90);
        $labels = array_column($timeline, 'date');
        $values = array_column($timeline, 'value');

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'سرمایه خوابیده (ریال)',
                    'data' => $values,
                    'borderColor' => $this->barbinBorderPalette()[0],
                    'backgroundColor' => 'rgba(245, 158, 11, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
        ];
    }
}