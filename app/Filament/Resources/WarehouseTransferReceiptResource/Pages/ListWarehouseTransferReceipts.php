<?php

namespace App\Filament\Resources\WarehouseTransferReceiptResource\Pages;

use App\Filament\Resources\WarehouseTransferReceiptResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWarehouseTransferReceipts extends ListRecords
{
    protected static string $resource = WarehouseTransferReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}