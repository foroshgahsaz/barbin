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
            Actions\Action::make('approve_incomplete')
                ->label('تأیید خروج کارتن ناقص')
                ->icon('heroicon-o-shield-check')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('تأیید مدیر برای کارتن ناقص')
                ->modalDescription('پس از تأیید، اسکن کارتن‌های با وضعیت «ناقص» روی این حواله مجاز می‌شود.')
                ->visible(fn () => auth()->user()?->can('warehouse.outbound_incomplete_approve')
                    && $this->record->incomplete_outbound_approved_at === null)
                ->action(function (): void {
                    $this->record->update([
                        'incomplete_outbound_approved_at' => now(),
                        'incomplete_outbound_approved_by' => auth()->id(),
                    ]);
                    \Filament\Notifications\Notification::make()->title('تأیید ثبت شد')->success()->send();
                }),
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
            Infolists\Components\TextEntry::make('incomplete_outbound_approved_at')
                ->label('تأیید خروج ناقص')
                ->shamsiDateTime()
                ->placeholder('—'),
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