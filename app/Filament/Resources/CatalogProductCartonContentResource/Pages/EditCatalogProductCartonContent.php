<?php

namespace App\Filament\Resources\CatalogProductCartonContentResource\Pages;

use App\Filament\Resources\CatalogProductCartonContentResource;
use Filament\Resources\Pages\EditRecord;

class EditCatalogProductCartonContent extends EditRecord
{
    protected static string $resource = CatalogProductCartonContentResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}