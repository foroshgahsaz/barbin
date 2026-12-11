<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseOutboundReceiptResource;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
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

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('receipt_number')->label('شماره خروج')->copyable(),
            Infolists\Components\TextEntry::make('warehouse.name')->label('انبار مبدأ'),
            Infolists\Components\TextEntry::make('destination')->label('مقصد خروج')->placeholder('—'),
            Infolists\Components\TextEntry::make('status')->label('وضعیت'),
            Infolists\Components\TextEntry::make('shipped_at')->label('تکمیل')->shamsiDateTime(),
            Infolists\Components\TextEntry::make('notes')->label('یادداشت')->placeholder('—'),
            Infolists\Components\TextEntry::make('carton_units_hint')
                ->label('')
                ->state('در بخش‌های پایین، کارتن‌های اسکن‌شده را با بارکد و تایم‌لاین ببینید.')
                ->columnSpanFull()
                ->color('gray'),
        ]);
    }
}