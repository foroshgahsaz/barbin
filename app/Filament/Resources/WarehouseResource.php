<?php

namespace App\Filament\Resources;

use App\Enums\WarehousePurpose;
use App\Filament\Support\BarbinBulkActions;
use App\Filament\Resources\WarehouseResource\Pages;
use App\Models\Warehouse;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WarehouseResource extends Resource
{
    protected static ?string $model = Warehouse::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'انبارها';

    protected static ?string $modelLabel = 'انبار';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('warehouse.manage') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')->label('کد کوتاه')->required()->maxLength(8)->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(128),
            Forms\Components\Toggle::make('is_central')->label('انبار مرکزی'),
            Forms\Components\Select::make('purpose')
                ->label('نوع انبار')
                ->options(collect(WarehousePurpose::cases())->mapWithKeys(fn (WarehousePurpose $p) => [$p->value => $p->labelFa()]))
                ->default(WarehousePurpose::Standard->value)
                ->required(),
            Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
            Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('کد'),
                Tables\Columns\TextColumn::make('name')->label('نام'),
                Tables\Columns\TextColumn::make('purpose')->label('نوع')->formatStateUsing(fn (WarehousePurpose $state) => $state->labelFa()),
                Tables\Columns\IconColumn::make('is_central')->label('مرکزی')->boolean(),
                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->actions([
                Tables\Actions\EditAction::make()->label('ویرایش'),
                Tables\Actions\DeleteAction::make()->label('حذف')
                    ->before(function (Warehouse $record): void {
                        if ($record->is_central) {
                            throw new \RuntimeException('انبار مرکزی قابل حذف نیست.');
                        }
                        if ($record->cartonUnits()->exists()) {
                            throw new \RuntimeException('این انبار کارتن دارد.');
                        }
                    }),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected(function (\Illuminate\Database\Eloquent\Collection $records): void {
                foreach ($records as $record) {
                    /** @var Warehouse $record */
                    if ($record->is_central) {
                        throw new \RuntimeException('انبار مرکزی قابل حذف نیست.');
                    }
                    if ($record->cartonUnits()->exists()) {
                        throw new \RuntimeException('انبار «'.$record->name.'» هنوز کارتن دارد.');
                    }
                    $record->delete();
                }
            }));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarehouses::route('/'),
            'create' => Pages\CreateWarehouse::route('/create'),
            'edit' => Pages\EditWarehouse::route('/{record}/edit'),
        ];
    }
}