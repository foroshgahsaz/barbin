<?php

namespace App\Filament\Resources\FinanceInventoryImportResource\Pages;

use App\Filament\Concerns\InteractsWithWarehouseLabelPrint;
use App\Filament\Resources\FinanceInventoryImportResource;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewFinanceInventoryImport extends ViewRecord
{
    use InteractsWithWarehouseLabelPrint;

    protected static string $resource = FinanceInventoryImportResource::class;

    protected function getHeaderActions(): array
    {
        return $this->warehouseLabelPrintHeaderActions($this->record);
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('original_filename')->label('فایل'),
            Infolists\Components\TextEntry::make('purpose')->label('نوع'),
            Infolists\Components\TextEntry::make('line_count')->label('تعداد ردیف'),
            Infolists\Components\IconEntry::make('skip_reconciliation')->label('بدون مغایرت')->boolean(),
            Infolists\Components\TextEntry::make('imported_at')->label('تاریخ')->dateTime(),
        ]);
    }
}