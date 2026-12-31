<?php

namespace App\Filament\Resources;

use App\Enums\WarehousePackingType;
use App\Filament\Support\BarbinBulkActions;
use App\Filament\Resources\CatalogProductPackingResource\Pages;
use App\Models\CatalogProductPacking;
use App\Services\Warehouse\ProductPackingResolver;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CatalogProductPackingResource extends Resource
{
    protected static ?string $model = CatalogProductPacking::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationLabel = 'بسته‌بندی کالا';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('warehouse.labels') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('product_code')->label('کد کالا')->required()->disabled(fn (?CatalogProductPacking $record) => $record !== null),
            Forms\Components\Select::make('packing_type')
                ->label('نوع')
                ->options(collect(WarehousePackingType::cases())->mapWithKeys(
                    fn (WarehousePackingType $type) => [$type->value => $type->labelFa()],
                )->all())
                ->required(),
            Forms\Components\TextInput::make('small_pieces')->label('پارچه نیمه کوچک')->numeric(),
            Forms\Components\TextInput::make('large_pieces')->label('پارچه نیمه بزرگ')->numeric(),
            Forms\Components\Toggle::make('confirmed')->label('تأیید شده'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product_code')->searchable()->label('کد'),
                Tables\Columns\TextColumn::make('packing_type')->label('نوع'),
                Tables\Columns\TextColumn::make('small_pieces')->label('کوچک'),
                Tables\Columns\TextColumn::make('large_pieces')->label('بزرگ'),
                Tables\Columns\IconColumn::make('confirmed')->boolean()->label('تأیید'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('sync_catalog')
                    ->label('پیشنهاد از کاتالوگ')
                    ->requiresConfirmation()
                    ->action(function (): void {
                        $resolver = app(ProductPackingResolver::class);
                        $codes = \App\Models\CatalogProduct::query()->pluck('product_code');
                        $n = 0;
                        foreach ($codes as $code) {
                            $resolver->forProductCode($code);
                            $n++;
                        }
                        Notification::make()->title("{$n} کد پردازش شد")->success()->send();
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCatalogProductPackings::route('/'),
            'edit' => Pages\EditCatalogProductPacking::route('/{record}/edit'),
        ];
    }
}