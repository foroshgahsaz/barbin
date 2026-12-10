<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseOutboundReceiptResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewWarehouseOutboundReceipt extends ViewRecord
{
    protected static string $resource = WarehouseOutboundReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('scan')
                ->label('اسکن خروج')
                ->url(fn () => static::getResource()::getUrl('scan', ['record' => $this->record])),
        ];
    }
}