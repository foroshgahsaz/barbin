<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\RelationManagers;

use App\Filament\Support\BarbinBulkActions;
use App\Models\CartonUnit;
use App\Models\CatalogProduct;
use App\Services\Warehouse\CartonScanLookupService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Table;

class OutboundLinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'کالاهای خروج';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('product_code')
                ->label('کد کالا')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(function ($state, Forms\Set $set): void {
                    $desc = CatalogProduct::query()->where('product_code', $state)->value('description');
                    if ($desc) {
                        $set('description', $desc);
                    }
                }),
            Forms\Components\TextInput::make('description')->label('شرح'),
            Forms\Components\TextInput::make('quantity_expected')
                ->label('تعداد کارتن خروج')
                ->numeric()
                ->minValue(1)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product_code')->label('کد'),
                Tables\Columns\TextColumn::make('description')->wrap()->label('شرح'),
                Tables\Columns\TextColumn::make('quantity_expected')->label('باید'),
                Tables\Columns\TextColumn::make('quantity_scanned')->label('اسکن‌شده'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->visible(fn (): bool => ! $this->getOwnerRecord()->linesAreLocked())
                    ->after(function (): void {
                        $this->getOwnerRecord()->update(['lines_planned' => true]);
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('shipped_cartons')
                    ->label('بارکد و تایم‌لاین')
                    ->icon('heroicon-o-qr-code')
                    ->color('warning')
                    ->visible(fn ($record) => $record->quantity_scanned > 0)
                    ->modalHeading(fn ($record) => 'کارتن‌های این خط — '.$record->product_code)
                    ->modalWidth(MaxWidth::SevenExtraLarge)
                    ->modalContent(function ($record) {
                        $lookup = app(CartonScanLookupService::class);
                        $results = $record->receipt->cartonUnits()
                            ->where('product_code', $record->product_code)
                            ->orderBy('serial')
                            ->get()
                            ->map(fn (CartonUnit $unit) => $lookup->bySerial($unit->serial))
                            ->all();

                        return view('filament.warehouse.outbound-line-shipped-cartons', [
                            'productCode' => $record->product_code,
                            'results' => $results,
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن'),
                Tables\Actions\EditAction::make()
                    ->visible(fn (): bool => ! $this->getOwnerRecord()->linesAreLocked()),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (): bool => ! $this->getOwnerRecord()->linesAreLocked())
                    ->after(function (): void {
                        $receipt = $this->getOwnerRecord();
                        if ($receipt->lines()->count() === 0) {
                            $receipt->update(['lines_planned' => false]);
                        }
                    }),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }
}
