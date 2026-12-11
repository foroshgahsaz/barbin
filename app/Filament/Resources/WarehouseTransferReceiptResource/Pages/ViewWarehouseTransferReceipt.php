<?php

namespace App\Filament\Resources\WarehouseTransferReceiptResource\Pages;

use App\Filament\Resources\WarehouseTransferReceiptResource;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewWarehouseTransferReceipt extends ViewRecord
{
    protected static string $resource = WarehouseTransferReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('scan')
                ->label('اسکن انتقال')
                ->url(fn () => static::getResource()::getUrl('scan', ['record' => $this->record])),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('receipt_number')->label('شماره'),
            Infolists\Components\TextEntry::make('fromWarehouse.name')->label('از انبار'),
            Infolists\Components\TextEntry::make('toWarehouse.name')->label('به انبار'),
            Infolists\Components\TextEntry::make('status')->label('وضعیت'),
            Infolists\Components\TextEntry::make('transferred_at')->label('تکمیل')->shamsiDateTime(),
            Infolists\Components\TextEntry::make('notes')->label('یادداشت'),
        ]);
    }
}