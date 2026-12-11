<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;
use App\Filament\Resources\WarehouseOutboundReceiptResource\RelationManagers\OutboundLinesRelationManager;
use App\Filament\Resources\WarehouseOutboundReceiptResource\RelationManagers\ShippedCartonsRelationManager;
use App\Models\Warehouse;
use App\Models\WarehouseOutboundReceipt;
use App\Support\Warehouse\ReceiptNumber;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WarehouseOutboundReceiptResource extends Resource
{
    protected static ?string $model = WarehouseOutboundReceipt::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $navigationLabel = 'حواله خروج';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('warehouse.outbound') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('receipt_number')
                ->label('شماره خروج')
                ->default(fn () => ReceiptNumber::outbound())
                ->required()
                ->unique(ignoreRecord: true)
                ->readOnly()
                ->dehydrated(),
            Forms\Components\Select::make('warehouse_id')
                ->label('انبار')
                ->relationship('warehouse', 'name')
                ->default(fn () => Warehouse::central()?->id)
                ->required(),
            Forms\Components\TextInput::make('destination')
                ->label('مقصد خروج')
                ->placeholder('مثلاً مشتری، شعبه، یا حمل‌کننده')
                ->maxLength(255),
            Forms\Components\Textarea::make('notes')->label('یادداشت'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('receipt_number')->label('شماره')->searchable(),
                Tables\Columns\TextColumn::make('warehouse.name')->label('انبار'),
                Tables\Columns\TextColumn::make('destination')->label('مقصد')->placeholder('—'),
                Tables\Columns\TextColumn::make('status')->label('وضعیت'),
                Tables\Columns\TextColumn::make('shipped_at')->label('تکمیل')->shamsiDateTime(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('scan')
                    ->label('اسکن خروج')
                    ->url(fn ($record) => static::getUrl('scan', ['record' => $record])),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            OutboundLinesRelationManager::class,
            ShippedCartonsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarehouseOutboundReceipts::route('/'),
            'create' => Pages\CreateWarehouseOutboundReceipt::route('/create'),
            'view' => Pages\ViewWarehouseOutboundReceipt::route('/{record}'),
            'scan' => Pages\ScanWarehouseOutboundReceipt::route('/{record}/scan'),
        ];
    }
}