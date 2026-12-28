<?php

namespace App\Filament\Pages;

use App\Models\FinanceInventoryImport;
use App\Services\Warehouse\OperationalStockService;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class WarehouseVarianceReportPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static string $view = 'filament.pages.warehouse-variance';

    protected static ?string $navigationLabel = 'مغایرت مالی';

    protected static ?string $title = 'مغایرت موجودی انبار و مالی';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 10;

    public ?int $finance_import_id = null;

    /** @var list<array<string, mixed>> */
    public array $rows = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('warehouse.reconcile') ?? false;
    }

    public function mount(): void
    {
        $latest = FinanceInventoryImport::query()
            ->where('skip_reconciliation', false)
            ->latest('imported_at')
            ->first();
        $this->finance_import_id = $latest?->id;
        $this->form->fill(['finance_import_id' => $this->finance_import_id]);
        $this->runReport();
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Select::make('finance_import_id')
                ->label('ایمپورت مالی')
                ->options(fn () => FinanceInventoryImport::query()->orderByDesc('imported_at')->pluck('original_filename', 'id'))
                ->live()
                ->afterStateUpdated(function ($state): void {
                    $this->finance_import_id = (int) $state;
                    $this->runReport();
                }),
        ]);
    }

    public function runReport(): void
    {
        if (! $this->finance_import_id) {
            $this->rows = [];

            return;
        }
        $import = FinanceInventoryImport::query()->with('lines')->find($this->finance_import_id);
        if ($import === null) {
            $this->rows = [];

            return;
        }
        $this->rows = app(OperationalStockService::class)->reconcileAgainstFinanceLines($import->lines);
    }
}