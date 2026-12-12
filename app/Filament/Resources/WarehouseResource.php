<?php

namespace App\Filament\Resources;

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

    protected static ?string $pluralModelLabel = 'انبارها';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('warehouse.manage') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('مشخصات انبار')
                ->icon('heroicon-o-building-storefront')
                ->schema([
                    Forms\Components\TextInput::make('code')
                        ->label('کد کوتاه')
                        ->required()
                        ->maxLength(8)
                        ->unique(ignoreRecord: true)
                        ->placeholder('VR')
                        ->helperText('برای سریال بارکد (مثلاً BRB-VR-...)'),
                    Forms\Components\TextInput::make('name')
                        ->label('نام انبار')
                        ->required()
                        ->maxLength(128),
                    Forms\Components\TextInput::make('sort_order')
                        ->label('ترتیب نمایش')
                        ->numeric()
                        ->default(0),
                ])->columns(['default' => 1, 'md' => 2]),
            Forms\Components\Section::make('وضعیت')
                ->icon('heroicon-o-shield-check')
                ->schema([
                    Forms\Components\Toggle::make('is_active')
                        ->label('فعال')
                        ->default(true),
                    Forms\Components\Toggle::make('is_central')
                        ->label('انبار مرکزی')
                        ->helperText('فقط یک انبار مرکزی فعال داشته باشید.')
                        ->live(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('کد')->badge()->color('gray')->fontFamily('mono'),
                Tables\Columns\TextColumn::make('name')->label('نام')->searchable()->weight('bold'),
                Tables\Columns\IconColumn::make('is_central')->label('مرکزی')->boolean(),
                Tables\Columns\IconColumn::make('is_active')->label('فعال')->boolean(),
                Tables\Columns\TextColumn::make('carton_units_count')
                    ->label('کارتن')
                    ->counts('cartonUnits')
                    ->badge()
                    ->color('amber'),
            ])
            ->defaultSort('sort_order')
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->recordUrl(fn ($record) => static::getUrl('edit', ['record' => $record]))
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function (Warehouse $record): void {
                        if ($record->is_central) {
                            throw new \RuntimeException('انبار مرکزی قابل حذف نیست.');
                        }
                        if ($record->cartonUnits()->exists()) {
                            throw new \RuntimeException('این انبار کارتن دارد.');
                        }
                    }),
            ])
            ->emptyStateHeading('انباری تعریف نشده')
            ->emptyStateDescription('اولین انبار خود را بسازید.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()->label('انبار جدید'),
            ]);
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