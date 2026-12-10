<?php

namespace App\Filament\Concerns;

use App\Enums\CartonHalfRole;
use App\Models\FinanceInventoryImport;
use App\Services\Warehouse\CartonLabelPrintService;
use Filament\Actions;
use Filament\Notifications\Notification;

trait InteractsWithWarehouseLabelPrint
{
    /**
     * @return list<Actions\Action>
     */
    protected function warehouseLabelPrintHeaderActions(?FinanceInventoryImport $import): array
    {
        if ($import === null) {
            return [];
        }

        if (! auth()->user()?->can('warehouse.labels')) {
            return [];
        }

        return [
            Actions\Action::make('print_small')
                ->label('چاپ نیمه کوچک (۳۱ و …)')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->requiresConfirmation()
                ->action(fn () => $this->printWarehouseLabels($import, CartonHalfRole::Small)),
            Actions\Action::make('print_large')
                ->label('چاپ نیمه بزرگ (۷۹ و …)')
                ->icon('heroicon-o-printer')
                ->color('warning')
                ->requiresConfirmation()
                ->action(fn () => $this->printWarehouseLabels($import, CartonHalfRole::Large)),
            Actions\Action::make('print_single')
                ->label('چاپ تک‌کارتن')
                ->icon('heroicon-o-printer')
                ->action(fn () => $this->printWarehouseLabels($import, CartonHalfRole::Single)),
        ];
    }

    protected function printWarehouseLabels(FinanceInventoryImport $import, CartonHalfRole $role): void
    {
        try {
            $result = app(CartonLabelPrintService::class)->printForFinanceImport(
                $import,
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
}