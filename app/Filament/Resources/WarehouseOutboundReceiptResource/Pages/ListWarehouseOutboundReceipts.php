<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseOutboundReceiptResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWarehouseOutboundReceipts extends ListRecords
{
    protected static string $resource = WarehouseOutboundReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}