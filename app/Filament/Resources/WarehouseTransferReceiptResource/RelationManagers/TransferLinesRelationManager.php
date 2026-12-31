<?php

namespace App\Filament\Resources\WarehouseTransferReceiptResource\RelationManagers;

use App\Filament\Support\BarbinBulkActions;
use App\Models\CatalogProduct;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TransferLinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'کالاهای انتقال';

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
                ->label('تعداد کارتن برای انتقال')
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
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }
}