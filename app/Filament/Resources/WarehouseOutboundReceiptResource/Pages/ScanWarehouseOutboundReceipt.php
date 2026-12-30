<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseOutboundReceiptResource;
use App\Services\Warehouse\CartonScanLookupService;
use App\Services\Warehouse\OutboundScanService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Validate;

class ScanWarehouseOutboundReceipt extends Page
{
    use InteractsWithRecord;

    protected static string $resource = WarehouseOutboundReceiptResource::class;

    protected static string $view = 'filament.resources.warehouse-outbound-scan';

    protected static ?string $title = 'اسکن خروج';

    #[Validate('required|string|min:3')]
    public string $serial = '';

    public string $driverName = '';

    public string $vehiclePlate = '';

    public ?string $lastMessage = null;

    public bool $lastOk = false;

    /** @var array<string, mixed>|null */
    public ?array $lastScan = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->load(['lines', 'warehouse', 'cartonUnits']);
        $this->driverName = (string) ($this->record->driver_name ?? '');
        $this->vehiclePlate = (string) ($this->record->vehicle_plate ?? '');

        if (! $this->record->isOpen()) {
            $this->redirect(WarehouseOutboundReceiptResource::getUrl('view', ['record' => $this->record]));
        }
    }

    public function submitScan(): void
    {
        $this->validate();
        try {
            $result = app(OutboundScanService::class)->scanSerial(
                $this->record,
                $this->serial,
                auth()->user(),
            );
            $this->lastOk = true;
            $this->lastMessage = 'روی حواله ثبت شد. موجودی بعد از پایان کم می‌شود.';
            $this->lastScan = app(CartonScanLookupService::class)->bySerial($result['unit']->serial);
            $this->serial = '';
            $this->refreshRecord();
        } catch (\Throwable $e) {
            $this->lastOk = false;
            $this->lastMessage = $e->getMessage();
            $this->lastScan = null;
        }
    }

    public function removeScan(string $serial): void
    {
        try {
            app(OutboundScanService::class)->removeSerial($this->record, $serial, auth()->user());
            $this->lastOk = true;
            $this->lastMessage = 'کارتن از حواله برداشته شد.';
            $this->lastScan = null;
            $this->refreshRecord();
        } catch (\Throwable $e) {
            $this->lastOk = false;
            $this->lastMessage = $e->getMessage();
        }
    }

    public function finishReceipt(): void
    {
        try {
            $receipt = app(OutboundScanService::class)->finish(
                $this->record,
                auth()->user(),
                $this->driverName,
                $this->vehiclePlate,
            );
            Notification::make()->title('حواله صادر شد')->success()->send();
            $this->redirect(route('warehouse.outbound.pdf', $receipt));
        } catch (\Throwable $e) {
            $this->lastOk = false;
            $this->lastMessage = $e->getMessage();
        }
    }

    private function refreshRecord(): void
    {
        $this->record->refresh()->load(['lines', 'warehouse', 'cartonUnits']);
    }
}
