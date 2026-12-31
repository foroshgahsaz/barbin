<?php

namespace App\Filament\Resources;

use App\Filament\Support\BarbinBulkActions;
use App\Filament\Resources\WarehouseTransferReceiptResource\Pages;
use App\Filament\Resources\WarehouseTransferReceiptResource\RelationManagers\TransferLinesRelationManager;
use App\Models\Warehouse;
use App\Models\WarehouseTransferReceipt;
use App\Support\Warehouse\ReceiptNumber;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WarehouseTransferReceiptResource extends Resource
{
    protected static ?string $model = WarehouseTransferReceipt::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationLabel = 'انتقال بین انبار';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('warehouse.transfer') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('receipt_number')
                ->label('شماره انتقال')
                ->default(fn () => ReceiptNumber::transfer())
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\Select::make('from_warehouse_id')
                ->label('از انبار')
                ->relationship('fromWarehouse', 'name')
                ->default(fn () => Warehouse::central()?->id)
                ->required(),
            Forms\Components\Select::make('to_warehouse_id')
                ->label('به انبار')
                ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id'))
                ->required()
                ->rules([
                    fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                        if ((int) $value === (int) $get('from_warehouse_id')) {
                            $fail('انبار مقصد باید متفاوت باشد.');
                        }
                    },
                ]),
            Forms\Components\Textarea::make('notes')->label('یادداشت'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('receipt_number')->label('شماره')->searchable(),
                Tables\Columns\TextColumn::make('fromWarehouse.name')->label('از'),
                Tables\Columns\TextColumn::make('toWarehouse.name')->label('به'),
                Tables\Columns\TextColumn::make('status')->label('وضعیت'),
                Tables\Columns\TextColumn::make('transferred_at')->label('تکمیل')->shamsiDateTime(),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('scan')
                    ->label('اسکن انتقال')
                    ->url(fn ($record) => static::getUrl('scan', ['record' => $record])),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('warehouse.manage') ?? false;
    }

    public static function getRelations(): array
    {
        return [TransferLinesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarehouseTransferReceipts::route('/'),
            'create' => Pages\CreateWarehouseTransferReceipt::route('/create'),
            'view' => Pages\ViewWarehouseTransferReceipt::route('/{record}'),
            'scan' => Pages\ScanWarehouseTransferReceipt::route('/{record}/scan'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['fromWarehouse', 'toWarehouse']);
    }
}