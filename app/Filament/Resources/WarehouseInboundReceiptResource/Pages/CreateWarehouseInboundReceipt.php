<?php

namespace App\Filament\Resources\WarehouseInboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseInboundReceiptResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWarehouseInboundReceipt extends CreateRecord
{
    protected static string $resource = WarehouseInboundReceiptResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}