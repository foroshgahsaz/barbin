<?php

namespace App\Filament\Pages;

use App\Filament\Pages\WarehouseCartonScanPage;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string $view = 'filament.pages.dashboard';

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'خانه';

    protected static ?int $navigationSort = -2;

    public function getTitle(): string
    {
        return 'داشبورد Barbin';
    }
}