<?php

namespace App\Filament\Resources\FinanceInventoryImportResource\Pages;

use App\Enums\CartonHalfRole;
use App\Filament\Resources\FinanceInventoryImportResource;
use App\Services\Warehouse\CartonLabelPrintService;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewFinanceInventoryImport extends ViewRecord
{
    protected static string $resource = FinanceInventoryImportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('print_small')
                ->label('چاپ نیمه کوچک (۳۱ و …)')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->requiresConfirmation()
                ->action(fn () => $this->printLabels(CartonHalfRole::Small)),
            Actions\Action::make('print_large')
                ->label('چاپ نیمه بزرگ (۷۹ و …)')
                ->icon('heroicon-o-printer')
                ->color('warning')
                ->requiresConfirmation()
                ->action(fn () => $this->printLabels(CartonHalfRole::Large)),
            Actions\Action::make('print_single')
                ->label('چاپ تک‌کارتن')
                ->icon('heroicon-o-printer')
                ->action(fn () => $this->printLabels(CartonHalfRole::Single)),
        ];
    }

    private function printLabels(CartonHalfRole $role): void
    {
        try {
            $result = app(CartonLabelPrintService::class)->printForFinanceImport(
                $this->record,
                auth()->user(),
                $role,
            );
            $url = route('warehouse.labels.pdf', ['token' => encrypt($result['relative'])]);
            $this->js("window.open('{$url}', '_blank')");
            Notification::make()->title('PDF آماده شد')->body("تعداد برچسب: {$result['count']}")->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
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