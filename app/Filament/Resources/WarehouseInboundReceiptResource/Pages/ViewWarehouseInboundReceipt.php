<?php

namespace App\Filament\Resources\WarehouseInboundReceiptResource\Pages;

use App\Filament\Resources\WarehouseInboundReceiptResource;
use Filament\Resources\Pages\ViewRecord;

class ViewWarehouseInboundReceipt extends ViewRecord
{
    protected static string $resource = WarehouseInboundReceiptResource::class;

    public function getSubheading(): ?string
    {
        return 'در تب «ردیف‌های کالا» فیلتر کنید، ردیف‌ها را تیک بزنید و از عملیات گروهی «چاپ Zebra — انتخاب‌شده‌ها» استفاده کنید. در صورت نبود سریال، چاپ خودکار سریال می‌سازد.';
    }
}