<?php

namespace App\Filament\Resources\WarehouseTransferReceiptResource\Pages;

use App\Filament\Resources\WarehouseTransferReceiptResource;
use App\Services\Warehouse\TransferScanService;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Validate;

class ScanWarehouseTransferReceipt extends Page
{
    use InteractsWithRecord;

    protected static string $resource = WarehouseTransferReceiptResource::class;

    protected static string $view = 'filament.resources.warehouse-transfer-scan';

    protected static ?string $title = 'اسکن انتقال';

    #[Validate('required|string|min:3')]
    public string $serial = '';

    public ?string $lastMessage = null;

    public bool $lastOk = false;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->load(['lines', 'fromWarehouse', 'toWarehouse']);
    }

    public function submitScan(): void
    {
        $this->validate();
        try {
            $result = app(TransferScanService::class)->scanSerial(
                $this->record->fresh(['lines', 'fromWarehouse', 'toWarehouse']),
                $this->serial,
                auth()->user(),
            );
            $this->lastOk = true;
            $this->lastMessage = 'انتقال ثبت شد: '.$result['unit']->serial.' → '.$result['unit']->warehouse->name;
            $this->serial = '';
            $this->record->refresh()->load('lines');
        } catch (\Throwable $e) {
            $this->lastOk = false;
            $this->lastMessage = $e->getMessage();
        }
    }
}