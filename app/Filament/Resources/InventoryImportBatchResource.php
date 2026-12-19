<?php

namespace App\Filament\Resources;

use App\Enums\FinanceImportPurpose;
use App\Enums\ImportBatchStatus;
use App\Filament\Resources\InventoryImportBatchResource\Pages;
use App\Models\CatalogProduct;
use App\Models\InventoryImportBatch;
use App\Services\Inventory\InventoryImportBatchDeletionService;
use App\Services\Inventory\InventoryImportService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class InventoryImportBatchResource extends Resource
{
    protected static ?string $model = InventoryImportBatch::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationLabel = 'بارگذاری موجودی';

    protected static ?string $modelLabel = 'فایل موجودی';

    protected static ?string $navigationGroup = 'انبار';

    protected static ?string $navigationDescription = 'یک فایل: snapshot، PDF فروش/شبکه‌ها، چاپ بارکد انبار';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('inventory.upload') ?? false;
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->can('inventory.confirm') || $user->can('inventory.upload'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\FileUpload::make('upload')
                ->label('فایل Excel موجودی')
                ->disk('local')
                ->directory('inventory-uploads')
                ->acceptedFileTypes([
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'application/vnd.ms-excel',
                    'text/csv',
                ])
                ->required(),
            Forms\Components\Select::make('warehouse_purpose')
                ->label('نوع برای بارکد انبار / مغایرت')
                ->options([
                    FinanceImportPurpose::Opening->value => 'موجودی اولیه (بدون مغایرت، چاپ لیبل)',
                    FinanceImportPurpose::Periodic->value => 'به‌روز مالی (برای مغایرت با سریال‌ها)',
                ])
                ->default(FinanceImportPurpose::Opening->value)
                ->required()
                ->helperText('پس از تأیید فایل، همان بارگذاری برای چاپ بارکد و گزارش مغایرت هم ثبت می‌شود.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('original_filename')->label('نام فایل')->searchable(),
                Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
                Tables\Columns\TextColumn::make('warehouse_purpose')->label('نوع بارکد'),
                Tables\Columns\TextColumn::make('row_count')->label('ردیف‌ها'),
                Tables\Columns\TextColumn::make('duplicate_codes_count')->label('کد تکراری'),
                Tables\Columns\TextColumn::make('positive_stock_count')->label('موجود'),
                Tables\Columns\TextColumn::make('zero_stock_count')->label('صفر'),
                Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->shamsiDateTime(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('confirm')
                    ->label('تأیید و ثبت Snapshot')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (InventoryImportBatch $record) => $record->status === ImportBatchStatus::Preview
                        && auth()->user()?->can('inventory.confirm'))
                    ->requiresConfirmation()
                    ->form(function (): array {
                        $fields = [];
                        if (! CatalogProduct::query()->exists()) {
                            $fields[] = Forms\Components\Checkbox::make('seed_catalog_reference')
                                ->label('ثبت این فایل به‌عنوان لیست مرجع (ایجاد سطر برای هر کد در صف تصویر)')
                                ->default(true)
                                ->helperText('برای اولین بار توصیه می‌شود تا همه کدها در صف «تصاویر محصولات» ساخته شوند.');
                        }

                        return $fields;
                    })
                    ->action(function (InventoryImportBatch $record, array $data) {
                        try {
                            $seed = (bool) ($data['seed_catalog_reference'] ?? false);
                            app(InventoryImportService::class)->confirm($record, $seed);
                            $message = 'موجودی با موفقیت ثبت شد';
                            if (CatalogProduct::query()->exists() && ! $seed) {
                                $message .= ' — کدهای جدید (در صورت وجود) به کاتالوگ افزوده شدند';
                            } elseif ($seed) {
                                $message .= ' — لیست مرجع کاتالوگ به‌روز شد';
                            }
                            Notification::make()->title($message)->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\DeleteAction::make()
                    ->label('حذف بارگذاری')
                    ->requiresConfirmation()
                    ->modalHeading('حذف فایل بارگذاری موجودی')
                    ->form(fn (InventoryImportBatch $record) => $record->inventory_snapshot_id
                        ? [
                            Forms\Components\Checkbox::make('delete_snapshot')
                                ->label('Snapshot تأییدشدهٔ مرتبط هم حذف شود')
                                ->helperText('در غیر این صورت فقط رکورد بارگذاری و فایل آپلود حذف می‌شود؛ تاریخچه snapshot می‌ماند.'),
                        ]
                        : [])
                    ->action(function (InventoryImportBatch $record, array $data): void {
                        app(InventoryImportBatchDeletionService::class)->delete(
                            $record,
                            (bool) ($data['delete_snapshot'] ?? false),
                        );
                    })
                    ->successNotificationTitle('بارگذاری موجودی حذف شد'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                            $service = app(InventoryImportBatchDeletionService::class);
                            foreach ($records as $record) {
                                $service->delete($record, false);
                            }
                        }),
                ]),
            ]);
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->with(['financeImport', 'snapshot']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInventoryImportBatches::route('/'),
            'create' => Pages\CreateInventoryImportBatch::route('/create'),
            'view' => Pages\ViewInventoryImportBatch::route('/{record}'),
        ];
    }
}