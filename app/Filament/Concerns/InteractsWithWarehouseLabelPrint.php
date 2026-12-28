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
            Actions\Action::make('zebra_print_small')
                ->label('چاپ Zebra — نیمه کوچک')
                ->icon('heroicon-o-printer')
                ->color('primary')
                ->requiresConfirmation()
                ->action(fn () => $this->zebraPrintWarehouseLabels($import, CartonHalfRole::Small)),
            Actions\Action::make('zebra_print_large')
                ->label('چاپ Zebra — نیمه بزرگ')
                ->icon('heroicon-o-printer')
                ->color('primary')
                ->requiresConfirmation()
                ->action(fn () => $this->zebraPrintWarehouseLabels($import, CartonHalfRole::Large)),
            Actions\Action::make('zebra_print_single')
                ->label('چاپ Zebra — تک‌کارتن')
                ->icon('heroicon-o-printer')
                ->color('primary')
                ->action(fn () => $this->zebraPrintWarehouseLabels($import, CartonHalfRole::Single)),
            Actions\Action::make('print_small')
                ->label('PDF — نیمه کوچک (۳۱ و …)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->requiresConfirmation()
                ->action(fn () => $this->printWarehouseLabels($import, CartonHalfRole::Small)),
            Actions\Action::make('print_large')
                ->label('PDF — نیمه بزرگ (۷۹ و …)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('warning')
                ->requiresConfirmation()
                ->action(fn () => $this->printWarehouseLabels($import, CartonHalfRole::Large)),
            Actions\Action::make('print_single')
                ->label('PDF — تک‌کارتن')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => $this->printWarehouseLabels($import, CartonHalfRole::Single)),
        ];
    }

    protected function zebraPrintWarehouseLabels(FinanceInventoryImport $import, CartonHalfRole $role): void
    {
        try {
            $result = app(CartonLabelPrintService::class)->prepareZplJobForFinanceImport(
                $import,
                auth()->user(),
                $role,
            );
            if (($result['delivery'] ?? '') === 'inline' && filled($result['inline_zpl'] ?? null)) {
                $payload = json_encode([
                    'token' => $result['token'],
                    'zpl' => $result['inline_zpl'],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                $this->js('window.barbinZebraPrintInline('.$payload.')');
            } else {
                $token = $result['token'];
                $this->js("window.barbinZebraPrintFromToken('{$token}')");
            }
            Notification::make()
                ->title('ارسال به Zebra')
                ->body("تعداد برچسب: {$result['count']}")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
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