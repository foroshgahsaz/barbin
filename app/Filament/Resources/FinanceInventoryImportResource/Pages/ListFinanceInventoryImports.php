<?php

namespace App\Filament\Resources\FinanceInventoryImportResource\Pages;

use App\Filament\Resources\FinanceInventoryImportResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFinanceInventoryImports extends ListRecords
{
    protected static string $resource = FinanceInventoryImportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('ایمپورت جدید'),
        ];
    }
}