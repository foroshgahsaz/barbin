<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseOutboundReceiptResource;
use App\Support\Warehouse\OutboundDestinationOptions;
use App\Support\Warehouse\ReceiptNumber;
use Filament\Resources\Pages\CreateRecord;

class CreateWarehouseOutboundReceipt extends CreateRecord
{
    protected static string $resource = WarehouseOutboundReceiptResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        if (blank($data['receipt_number'] ?? null)) {
            $data['receipt_number'] = ReceiptNumber::outbound();
        }
        $data['destination'] = OutboundDestinationOptions::normalize($data['destination'] ?? null);

        return $data;
    }
}