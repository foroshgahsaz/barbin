<?php

namespace App\Filament\Resources;

use App\Enums\WarehouseReceiptStatus;
use App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;
use App\Filament\Resources\WarehouseOutboundReceiptResource\RelationManagers\OutboundLinesRelationManager;
use App\Filament\Resources\WarehouseOutboundReceiptResource\RelationManagers\ShippedCartonsRelationManager;
use App\Filament\Support\BarbinBulkActions;
use App\Models\Warehouse;
use App\Models\WarehouseOutboundReceipt;
use App\Support\Warehouse\OutboundDestinationOptions;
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

    protected static ?string $modelLabel = 'حواله خروج';

    protected static ?string $pluralModelLabel = 'حواله‌های خروج';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 7;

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
                ->disabled()
                ->dehydrated()
                ->helperText('شماره به‌صورت خودکار ساخته می‌شود و قابل تغییر نیست.'),
            Forms\Components\Select::make('warehouse_id')
                ->label('انبار')
                ->relationship('warehouse', 'name')
                ->default(fn () => Warehouse::central()?->id)
                ->required(),
            Forms\Components\Select::make('destination')
                ->label('مقصد خروج')
                ->placeholder('چند حرف از مقصد را بنویسید')
                ->searchable()
                ->native(false)
                ->searchPrompt('برای دیدن مقاصد قبلی چند حرف بنویسید')
                ->searchingMessage('در حال جستجو...')
                ->noSearchResultsMessage('مقصدی پیدا نشد — از دکمه + مقصد جدید بسازید')
                ->getSearchResultsUsing(fn (?string $search): array => OutboundDestinationOptions::search($search))
                ->getOptionLabelUsing(fn ($value): ?string => filled($value) ? (string) $value : null)
                ->createOptionForm([
                    Forms\Components\TextInput::make('destination')
                        ->label('مقصد جدید')
                        ->required()
                        ->maxLength(255),
                ])
                ->createOptionUsing(fn (array $data): ?string => OutboundDestinationOptions::normalize($data['destination'] ?? null))
                ->createOptionModalHeading('مقصد جدید')
                ->helperText('با چند حرف، مقاصد قبلی نمایش داده می‌شود. اگر مقصد تازه است، دکمه + را بزنید.'),
            Forms\Components\TextInput::make('driver_name')
                ->label('نام راننده')
                ->maxLength(128)
                ->helperText('قبل از صدور حواله لازم است. روی صفحه اسکن هم می‌توان وارد کرد.'),
            Forms\Components\TextInput::make('vehicle_plate')
                ->label('شماره ماشین')
                ->maxLength(32),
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
                Tables\Columns\TextColumn::make('driver_name')->label('راننده')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn ($state) => $state->labelFa()),
                Tables\Columns\TextColumn::make('shipped_at')->label('صدور')->shamsiDateTime(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('scan')
                    ->label('اسکن خروج')
                    ->visible(fn ($record) => $record->isOpen())
                    ->url(fn ($record) => static::getUrl('scan', ['record' => $record])),
                Tables\Actions\Action::make('print')
                    ->label('چاپ حواله')
                    ->icon('heroicon-o-printer')
                    ->visible(fn ($record) => $record->status === WarehouseReceiptStatus::Completed)
                    ->url(fn ($record) => route('warehouse.outbound.pdf', $record))
                    ->openUrlInNewTab(),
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
