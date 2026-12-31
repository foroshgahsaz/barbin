<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WarehouseInboundReceiptResource\Pages;
use App\Filament\Resources\WarehouseInboundReceiptResource\RelationManagers\LinesRelationManager;
use App\Filament\Support\BarbinBulkActions;
use App\Models\Warehouse;
use App\Models\WarehouseInboundReceipt;
use App\Support\Warehouse\ReceiptNumber;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WarehouseInboundReceiptResource extends Resource
{
    protected static ?string $model = WarehouseInboundReceipt::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static ?string $navigationLabel = 'حواله ورود';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('warehouse.labels') ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('warehouse.manage') ?? false;
    }

    public static function form(Form $form): Form
    {
        $centralId = Warehouse::central()?->id;

        return $form->schema([
            Forms\Components\TextInput::make('receipt_number')
                ->label('شماره حواله')
                ->default(fn () => ReceiptNumber::inbound())
                ->required()
                ->maxLength(64)
                ->unique(ignoreRecord: true),
            Forms\Components\Select::make('warehouse_id')
                ->label('انبار')
                ->relationship('warehouse', 'name')
                ->default($centralId)
                ->required(),
            Forms\Components\DateTimePicker::make('received_at')
                ->label('تاریخ ورود')
                ->default(now())
                ->required(),
            Forms\Components\Textarea::make('notes')->label('یادداشت')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('receipt_number')->label('شماره')->searchable(),
                Tables\Columns\TextColumn::make('warehouse.name')->label('انبار'),
                Tables\Columns\TextColumn::make('status')->label('وضعیت'),
                Tables\Columns\TextColumn::make('received_at')->label('تاریخ')->shamsiDateTime(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarehouseInboundReceipts::route('/'),
            'create' => Pages\CreateWarehouseInboundReceipt::route('/create'),
            'view' => Pages\ViewWarehouseInboundReceipt::route('/{record}'),
            'edit' => Pages\EditWarehouseInboundReceipt::route('/{record}/edit'),
        ];
    }
}