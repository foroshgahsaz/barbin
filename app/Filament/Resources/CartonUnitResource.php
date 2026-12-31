<?php

namespace App\Filament\Resources;

use App\Enums\CartonContentStatus;
use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Filament\Support\BarbinBulkActions;
use App\Filament\Pages\WarehouseCartonScanPage;
use App\Filament\Resources\CartonUnitResource\Pages;
use App\Models\CartonUnit;
use App\Models\Warehouse;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CartonUnitResource extends Resource
{
    protected static ?string $model = CartonUnit::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationLabel = 'موجودی انبار';

    protected static ?string $modelLabel = 'کارتن';

    protected static ?string $pluralModelLabel = 'موجودی انبار';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'warehouse-stock';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user !== null && (
            $user->can('inventory.view')
            || $user->can('warehouse.scan')
            || $user->can('warehouse.labels')
        );
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('warehouse.manage') ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['warehouse', 'catalogProduct', 'inboundLine', 'outboundReceipt']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('warehouse.name')
                    ->label('انبار')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('product_code')
                    ->label('کد کالا')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('product_description')
                    ->label('شرح')
                    ->wrap()
                    ->getStateUsing(fn (CartonUnit $record): string => $record->productDescription() ?? '—')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $inner) use ($search): void {
                            $inner->whereHas('catalogProduct', fn (Builder $product) => $product->where('description', 'like', '%'.$search.'%'))
                                ->orWhereHas('inboundLine', fn (Builder $line) => $line->where('description', 'like', '%'.$search.'%'));
                        });
                    }),
                Tables\Columns\TextColumn::make('serial')
                    ->label('سریال')
                    ->fontFamily('mono')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('half_role')
                    ->label('نوع کارتن')
                    ->formatStateUsing(fn (CartonHalfRole $state): string => $state->labelFa())
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (CartonUnitStatus $state, CartonUnit $record): string => $record->isReservedForOutbound() ? 'رزرو خروج' : $state->labelFa())
                    ->color(fn (CartonUnitStatus $state, CartonUnit $record): string => $record->isReservedForOutbound() ? 'warning' : match ($state) {
                        CartonUnitStatus::InStock => 'success',
                        CartonUnitStatus::Shipped => 'gray',
                        CartonUnitStatus::Void => 'danger',
                    }),
                Tables\Columns\TextColumn::make('outboundReceipt.receipt_number')
                    ->label('حواله خروج')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('content_status')
                    ->label('محتوا')
                    ->formatStateUsing(fn (?CartonContentStatus $state): string => $state?->labelFa() ?? '—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('received_at')
                    ->label('ورود')
                    ->shamsiDateTime()
                    ->sortable(),
            ])
            ->defaultSort('received_at', 'desc')
            ->groups([
                Tables\Grouping\Group::make('warehouse.name')->label('انبار'),
                Tables\Grouping\Group::make('product_code')->label('کد کالا'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('warehouse_id')
                    ->label('انبار')
                    ->options(fn (): array => Warehouse::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options(collect(CartonUnitStatus::cases())->mapWithKeys(
                        fn (CartonUnitStatus $status): array => [$status->value => $status->labelFa()],
                    )->all())
                    ->default(CartonUnitStatus::InStock->value),
                Tables\Filters\SelectFilter::make('half_role')
                    ->label('نوع کارتن')
                    ->options(collect(CartonHalfRole::cases())->mapWithKeys(
                        fn (CartonHalfRole $role): array => [$role->value => $role->labelFa()],
                    )->all()),
                Tables\Filters\SelectFilter::make('content_status')
                    ->label('وضعیت محتوا')
                    ->options(collect(CartonContentStatus::cases())->mapWithKeys(
                        fn (CartonContentStatus $status): array => [$status->value => $status->labelFa()],
                    )->all()),
            ])
            ->actions([
                Tables\Actions\Action::make('timeline')
                    ->label('تایم‌لاین')
                    ->icon('heroicon-o-qr-code')
                    ->url(fn (CartonUnit $record): string => WarehouseCartonScanPage::getUrl().'?serial='.urlencode($record->serial))
                    ->visible(fn (): bool => auth()->user()?->can('warehouse.scan') ?? false),
            ])
            ->paginated([25, 50, 100])
            ->emptyStateHeading('کارتنی با این فیلتر نیست')
            ->emptyStateDescription('انبار، وضعیت یا کد کالا را عوض کنید. پیش‌فرض فقط کارتن‌های موجود را نشان می‌دهد.')
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCartonUnits::route('/'),
        ];
    }
}
