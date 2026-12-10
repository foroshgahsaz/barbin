<?php

namespace App\Filament\Resources\InventoryImportBatchResource\Pages;

use App\Enums\ImportBatchStatus;
use App\Filament\Concerns\InteractsWithWarehouseLabelPrint;
use App\Filament\Resources\InventoryImportBatchResource;
use App\Models\CatalogProduct;
use App\Services\Inventory\InventoryImportService;
use App\Services\Warehouse\FinanceInventoryImportService;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewInventoryImportBatch extends ViewRecord
{
    use InteractsWithWarehouseLabelPrint;

    protected static string $resource = InventoryImportBatchResource::class;

    protected function getHeaderActions(): array
    {
        $actions = array_merge(
            $this->confirmHeaderAction(),
            $this->warehouseLabelPrintHeaderActions($this->record->financeImport),
        );

        if ($this->record->status === ImportBatchStatus::Confirmed
            && $this->record->financeImport === null
            && auth()->user()?->can('inventory.confirm')) {
            $actions[] = Actions\Action::make('sync_finance')
                ->label('همگام‌سازی بارکد از همین فایل')
                ->icon('heroicon-o-arrow-path')
                ->action(function (): void {
                    try {
                        app(FinanceInventoryImportService::class)->syncFromInventoryBatch($this->record->fresh());
                        $this->record->refresh()->load('financeImport');
                        Notification::make()->title('رکورد بارکد / مغایرت ساخته شد')->success()->send();
                    } catch (\Throwable $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                });
        }

        return $actions;
    }

    /**
     * @return list<Actions\Action>
     */
    private function confirmHeaderAction(): array
    {
        if ($this->record->status !== ImportBatchStatus::Preview
            || ! auth()->user()?->can('inventory.confirm')) {
            return [];
        }

        return [
            Actions\Action::make('confirm')
                ->label('تأیید و ثبت Snapshot + بارکد')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->form(function (): array {
                    $fields = [];
                    if (! CatalogProduct::query()->exists()) {
                        $fields[] = \Filament\Forms\Components\Checkbox::make('seed_catalog_reference')
                            ->label('ثبت این فایل به‌عنوان لیست مرجع (ایجاد سطر برای هر کد در صف تصویر)')
                            ->default(true);
                    }

                    return $fields;
                })
                ->action(function (array $data): void {
                    try {
                        $seed = (bool) ($data['seed_catalog_reference'] ?? false);
                        app(InventoryImportService::class)->confirm($this->record->fresh(), $seed);
                        $this->record->refresh()->load(['snapshot', 'financeImport']);
                        Notification::make()->title('موجودی، snapshot و رکورد بارکد ثبت شد')->success()->send();
                    } catch (\Throwable $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('original_filename')->label('فایل'),
            Infolists\Components\TextEntry::make('status')->label('وضعیت'),
            Infolists\Components\TextEntry::make('warehouse_purpose')->label('نوع بارکد / مغایرت'),
            Infolists\Components\TextEntry::make('row_count')->label('ردیف‌ها'),
            Infolists\Components\TextEntry::make('duplicate_codes_count')->label('کد تکراری'),
            Infolists\Components\TextEntry::make('positive_stock_count')->label('موجود'),
            Infolists\Components\TextEntry::make('financeImport.line_count')->label('ردیف بارکد (پس از کارتن مادر)'),
            Infolists\Components\TextEntry::make('snapshot.id')->label('Snapshot #'),
            Infolists\Components\TextEntry::make('created_at')->label('آپلود')->dateTime(),
            Infolists\Components\TextEntry::make('confirmed_at')->label('تأیید')->dateTime(),
        ]);
    }
}