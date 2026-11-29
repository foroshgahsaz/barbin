<?php

namespace App\Filament\Resources\SalesFileResource\Pages;

use App\Filament\Resources\SalesFileResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewSalesFile extends ViewRecord
{
    protected static string $resource = SalesFileResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            TextEntry::make('title')->label('عنوان'),
            TextEntry::make('product_count')->label('تعداد محصول'),
            TextEntry::make('processing_status')->label('وضعیت'),
            ViewEntry::make('items')
                ->label('فهرست کالا')
                ->columnSpanFull()
                ->view('filament.infolists.sales-file-items-table'),
        ]);
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->record->loadMissing('items');
    }
}
