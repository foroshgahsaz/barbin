<?php

namespace App\Filament\Resources;

use App\Enums\CartonHalfRole;
use App\Filament\Support\BarbinBulkActions;
use App\Filament\Resources\CatalogProductCartonContentResource\Pages;
use App\Models\CatalogProduct;
use App\Models\CatalogProductCartonContent;
use App\Services\Warehouse\ProductCartonContentCatalogService;
use App\Services\Warehouse\ProductCartonContentDefinitionService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CatalogProductCartonContentResource extends Resource
{
    protected static ?string $model = CatalogProductCartonContent::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'فهرست اقلام کارتن';

    protected static ?string $modelLabel = 'فهرست کارتن';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('warehouse.content_define') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('product_code')->label('کد کالا')->disabled(),
            Forms\Components\Placeholder::make('half_role_label')
                ->label('نوع کارتن')
                ->content(fn (CatalogProductCartonContent $record) => $record->half_role->labelFa()),
            Forms\Components\Placeholder::make('description')
                ->label('شرح کالا')
                ->content(fn (CatalogProductCartonContent $record) => CatalogProduct::query()
                    ->where('product_code', $record->product_code)
                    ->value('description') ?? '—'),
            Forms\Components\Repeater::make('lines')
                ->relationship()
                ->label('اقلام داخل کارتن')
                ->schema([
                    Forms\Components\TextInput::make('component_name')
                        ->label('نام قلم (فارسی)')
                        ->required()
                        ->maxLength(128),
                    Forms\Components\TextInput::make('quantity')
                        ->label('تعداد در کارتن کامل')
                        ->numeric()
                        ->minValue(1)
                        ->default(1)
                        ->required(),
                    Forms\Components\TextInput::make('scan_code')
                        ->label('بارکد قلم (اختیاری)')
                        ->helperText('اگر روی هر قلم بارکد جدا دارید، اینجا ثبت کنید تا با اسکن شمارش شود.')
                        ->maxLength(64),
                    Forms\Components\Hidden::make('sort_order')->default(0),
                ])
                ->orderColumn('sort_order')
                ->reorderable()
                ->addActionLabel('افزودن قلم')
                ->minItems(1)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product_code')->label('کد')->searchable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('شرح')
                    ->getStateUsing(fn (CatalogProductCartonContent $record) => CatalogProduct::query()
                        ->where('product_code', $record->product_code)
                        ->value('description'))
                    ->wrap()
                    ->limit(50),
                Tables\Columns\TextColumn::make('half_role')
                    ->label('کارتن')
                    ->formatStateUsing(fn (CartonHalfRole $state) => $state->labelFa()),
                Tables\Columns\TextColumn::make('lines_count')->counts('lines')->label('تعداد اقلام'),
                Tables\Columns\IconColumn::make('is_defined')
                    ->label('تعریف شده')
                    ->boolean()
                    ->getStateUsing(fn (CatalogProductCartonContent $record) => $record->lines()->exists()),
            ])
            ->defaultSort('product_code')
            ->filters([
                Tables\Filters\TernaryFilter::make('defined')
                    ->label('وضعیت تعریف')
                    ->trueLabel('تعریف شده')
                    ->falseLabel('نیاز به تعریف')
                    ->queries(
                        true: fn (Builder $query) => $query->has('lines'),
                        false: fn (Builder $query) => $query->doesntHave('lines'),
                        blank: fn (Builder $query) => $query,
                    ),
            ])
            ->headerActions([
                Tables\Actions\Action::make('sync_inventory')
                    ->label('همگام‌سازی با موجودی انبار')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->modalDescription('کدهای کالا از آخرین snapshot، ایمپورت مالی و کاتالوگ خوانده می‌شود و ردیف‌های جدید (به‌ازای هر نوع کارتن) اضافه می‌گردد.')
                    ->action(function (): void {
                        $created = app(ProductCartonContentDefinitionService::class)
                            ->syncRowsFromInventoryCatalog(app(ProductCartonContentCatalogService::class));
                        Notification::make()
                            ->title('همگام‌سازی انجام شد')
                            ->body("{$created} ردیف جدید اضافه شد.")
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('تعریف اقلام'),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCatalogProductCartonContents::route('/'),
            'edit' => Pages\EditCatalogProductCartonContent::route('/{record}/edit'),
        ];
    }
}