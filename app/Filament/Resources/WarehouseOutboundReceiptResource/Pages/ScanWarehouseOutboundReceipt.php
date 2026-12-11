<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseOutboundReceiptResource;
use App\Services\Warehouse\CartonScanLookupService;
use App\Services\Warehouse\OutboundScanService;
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

    public ?string $lastMessage = null;

    public bool $lastOk = false;

    /** @var array<string, mixed>|null */
    public ?array $lastScan = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->load(['lines', 'warehouse']);
    }

    public function submitScan(): void
    {
        $this->validate();
        try {
            $scannedSerial = $this->serial;
            $result = app(OutboundScanService::class)->scanSerial(
                $this->record->fresh(['lines']),
                $scannedSerial,
                auth()->user(),
            );
            $this->lastOk = true;
            $this->lastMessage = 'ثبت شد و از موجودی کم شد.';
            $this->lastScan = app(CartonScanLookupService::class)->bySerial($result['unit']->serial);
            $this->serial = '';
            $this->record->refresh()->load('lines');
        } catch (\Throwable $e) {
            $this->lastOk = false;
            $this->lastMessage = $e->getMessage();
            $this->lastScan = null;
        }
    }
}