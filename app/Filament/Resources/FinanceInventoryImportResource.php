<?php

namespace App\Filament\Resources;

use App\Enums\CartonHalfRole;
use App\Enums\FinanceImportPurpose;
use App\Filament\Support\BarbinBulkActions;
use App\Filament\Resources\FinanceInventoryImportResource\Pages;
use App\Models\FinanceInventoryImport;
use App\Services\Warehouse\FinanceInventoryImportDeletionService;
use App\Services\Warehouse\CartonLabelPrintService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FinanceInventoryImportResource extends Resource
{
    protected static ?string $model = FinanceInventoryImport::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-arrow-down';

    protected static ?string $navigationLabel = 'ایمپورت مالی';

    protected static ?string $modelLabel = 'ایمپورت مالی';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('warehouse.finance_import') ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('warehouse.finance_import') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\FileUpload::make('upload')
                ->label('فایل موجودی مالی')
                ->required()
                ->disk('local')
                ->directory('finance-inventory-uploads')
                ->acceptedFileTypes([
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'text/csv',
                ]),
            Forms\Components\Select::make('purpose')
                ->label('نوع')
                ->options([
                    FinanceImportPurpose::Opening->value => 'موجودی اولیه (بدون مغایرت)',
                    FinanceImportPurpose::Periodic->value => 'به‌روز مالی (برای مغایرت)',
                ])
                ->default(FinanceImportPurpose::Opening->value)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#'),
                Tables\Columns\TextColumn::make('original_filename')->label('فایل'),
                Tables\Columns\TextColumn::make('purpose')->label('نوع'),
                Tables\Columns\TextColumn::make('line_count')->label('ردیف'),
                Tables\Columns\IconColumn::make('skip_reconciliation')->label('بدون مغایرت')->boolean(),
                Tables\Columns\TextColumn::make('imported_at')->label('تاریخ')->shamsiDateTime(),
            ])
            ->defaultSort('imported_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->label('حذف')
                    ->action(fn (FinanceInventoryImport $record) => app(FinanceInventoryImportDeletionService::class)->delete($record)),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected(function (\Illuminate\Database\Eloquent\Collection $records): void {
                $service = app(FinanceInventoryImportDeletionService::class);
                foreach ($records as $record) {
                    /** @var FinanceInventoryImport $record */
                    $service->delete($record);
                }
            }));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFinanceInventoryImports::route('/'),
            'create' => Pages\CreateFinanceInventoryImport::route('/create'),
            'view' => Pages\ViewFinanceInventoryImport::route('/{record}'),
        ];
    }
}