<?php

namespace App\Filament\Resources\WarehouseTransferReceiptResource\Pages;

use App\Filament\Resources\WarehouseTransferReceiptResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWarehouseTransferReceipt extends CreateRecord
{
    protected static string $resource = WarehouseTransferReceiptResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}