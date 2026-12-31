<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\RelationManagers;

use App\Filament\Support\BarbinBulkActions;
use App\Filament\Pages\WarehouseCartonScanPage;
use App\Models\CartonUnit;
use App\Services\Warehouse\CartonScanLookupService;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Table;

class ShippedCartonsRelationManager extends RelationManager
{
    protected static string $relationship = 'cartonUnits';

    protected static ?string $title = 'کارتن‌های این حواله';

    protected static ?string $modelLabel = 'کارتن';

    public function isReadOnly(): bool
    {
        return ! (auth()->user()?->can('warehouse.manage') ?? false);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('serial')
            ->columns([
                Tables\Columns\TextColumn::make('product_code')->label('کد')->fontFamily('mono'),
                Tables\Columns\TextColumn::make('serial')->label('سریال / بارکد')->fontFamily('mono')->searchable(),
                Tables\Columns\TextColumn::make('half_role')
                    ->label('نوع')
                    ->formatStateUsing(fn ($state) => $state->labelFa(null)),
                Tables\Columns\TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn ($state) => $state->labelFa()),
                Tables\Columns\TextColumn::make('shipped_at')->label('زمان خروج')->shamsiDateTime()->placeholder('هنوز صادر نشده'),
            ])
            ->actions([
                Tables\Actions\Action::make('barcode_timeline')
                    ->label('بارکد و تایم‌لاین')
                    ->icon('heroicon-o-qr-code')
                    ->color('warning')
                    ->modalHeading(fn (CartonUnit $record) => 'کارتن '.$record->serial)
                    ->modalWidth(MaxWidth::SevenExtraLarge)
                    ->modalContent(fn (CartonUnit $record) => view('filament.warehouse.carton-detail-grid', [
                        'result' => app(CartonScanLookupService::class)->bySerial($record->serial),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن'),
                Tables\Actions\Action::make('open_scan_page')
                    ->label('صفحه ردیابی')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (CartonUnit $record) => WarehouseCartonScanPage::getUrl().'?serial='.urlencode($record->serial))
                    ->openUrlInNewTab(),
            ])
            ->emptyStateHeading('هنوز کارتنی اسکن نشده')
            ->emptyStateDescription('از «اسکن خروج» بارکد کارتن‌ها را ثبت کنید.')
            ->emptyStateIcon('heroicon-o-qr-code')
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }
}
