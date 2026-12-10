<?php

namespace App\Filament\Resources\WarehouseOutboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseOutboundReceiptResource;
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

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->load(['lines', 'warehouse']);
    }

    public function submitScan(): void
    {
        $this->validate();
        try {
            $result = app(OutboundScanService::class)->scanSerial(
                $this->record->fresh(['lines']),
                $this->serial,
                auth()->user(),
            );
            $this->lastOk = true;
            $this->lastMessage = 'ثبت شد: '.$result['unit']->product_code.' — '.$result['unit']->serial;
            $this->serial = '';
            $this->record->refresh()->load('lines');
        } catch (\Throwable $e) {
            $this->lastOk = false;
            $this->lastMessage = $e->getMessage();
        }
    }
}