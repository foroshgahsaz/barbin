<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;

use App\Enums\WarehouseReceiptStatus;
use App\Filament\Resources\WarehouseOutboundReceiptResource;
use App\Services\Warehouse\OutboundScanService;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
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
                    Notification::make()->title('تأیید ثبت شد')->success()->send();
                }),
            Actions\Action::make('scan')
                ->label('اسکن خروج')
                ->visible(fn () => $this->record->isOpen())
                ->url(fn () => static::getResource()::getUrl('scan', ['record' => $this->record])),
            Actions\Action::make('print')
                ->label('چاپ حواله')
                ->icon('heroicon-o-printer')
                ->visible(fn () => $this->record->status === WarehouseReceiptStatus::Completed)
                ->url(fn () => route('warehouse.outbound.pdf', $this->record))
                ->openUrlInNewTab(),
            Actions\Action::make('cancel')
                ->label('ابطال حواله')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('کارتن‌های رزروشده به موجودی برمی‌گردند و حواله باطل می‌شود.')
                ->visible(fn () => $this->record->isOpen())
                ->action(function (): void {
                    app(OutboundScanService::class)->cancel($this->record);
                    Notification::make()->title('حواله باطل شد')->success()->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('receipt_number')->label('شماره خروج')->copyable(),
            Infolists\Components\TextEntry::make('warehouse.name')->label('انبار مبدأ'),
            Infolists\Components\TextEntry::make('destination')->label('مقصد خروج')->placeholder('—'),
            Infolists\Components\TextEntry::make('driver_name')->label('راننده')->placeholder('—'),
            Infolists\Components\TextEntry::make('vehicle_plate')->label('شماره ماشین')->placeholder('—'),
            Infolists\Components\TextEntry::make('status')->label('وضعیت')->formatStateUsing(fn ($state) => $state->labelFa()),
            Infolists\Components\TextEntry::make('incomplete_outbound_approved_at')
                ->label('تأیید خروج ناقص')
                ->shamsiDateTime()
                ->placeholder('—'),
            Infolists\Components\TextEntry::make('shipped_at')->label('صدور')->shamsiDateTime(),
            Infolists\Components\TextEntry::make('notes')->label('یادداشت')->placeholder('—'),
            Infolists\Components\TextEntry::make('carton_units_hint')
                ->label('')
                ->state('در بخش‌های پایین، کارتن‌های اسکن‌شده را با بارکد و تایم‌لاین ببینید.')
                ->columnSpanFull()
                ->color('gray'),
        ]);
    }
}
