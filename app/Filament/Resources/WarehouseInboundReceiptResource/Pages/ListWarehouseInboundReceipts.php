<?php

namespace App\Filament\Resources\WarehouseInboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseInboundReceiptResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWarehouseInboundReceipts extends ListRecords
{
    protected static string $resource = WarehouseInboundReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}