<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseOutboundReceiptResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWarehouseOutboundReceipt extends CreateRecord
{
    protected static string $resource = WarehouseOutboundReceiptResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}