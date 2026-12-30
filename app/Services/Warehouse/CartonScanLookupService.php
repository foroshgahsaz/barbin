<?php

namespace App\Services\Warehouse;

use App\Enums\CartonUnitStatus;
use App\Models\CartonUnit;
use App\Models\CatalogProduct;
use App\Models\CatalogProductPacking;
use App\Support\JalaliDate;
use Picqer\Barcode\BarcodeGeneratorPNG;

class CartonScanLookupService
{
    /**
     * @return array<string, mixed>
     */
    public function bySerial(string $serial): array
    {
        $serial = trim($serial);
        $unit = CartonUnit::query()->with(['warehouse', 'events.user', 'inboundReceipt', 'outboundReceipt'])->where('serial', $serial)->first();
        if ($unit === null) {
            throw new \InvalidArgumentException('سریال یافت نشد.');
        }

        $packing = CatalogProductPacking::query()->where('product_code', $unit->product_code)->first();
        $description = CatalogProduct::query()->where('product_code', $unit->product_code)->value('description');
        $halfRole = $unit->half_role;
        $pieces = match ($halfRole?->value) {
            'small' => $packing?->small_pieces,
            'large' => $packing?->large_pieces,
            default => null,
        };

        $statusFa = match ($unit->status) {
            CartonUnitStatus::InStock => $unit->isReservedForOutbound() ? 'رزرو خروج' : 'در انبار',
            CartonUnitStatus::Shipped => 'خارج شده',
            CartonUnitStatus::Void => 'باطل',
            default => '—',
        };

        $generator = new BarcodeGeneratorPNG;
        $barcodeDataUri = 'data:image/png;base64,'.base64_encode(
            $generator->getBarcode($unit->serial, $generator::TYPE_CODE_128, 1.15, 32),
        );

        return [
            'serial' => $unit->serial,
            'barcode_data_uri' => $barcodeDataUri,
            'product_code' => $unit->product_code,
            'description' => $description,
            'half_role' => $halfRole?->labelFa($pieces) ?? '—',
            'status' => $unit->status?->value,
            'status_fa' => $statusFa,
            'content_status' => $unit->content_status?->value,
            'content_status_fa' => $unit->content_status?->labelFa() ?? 'کنترل نشده',
            'warehouse' => $unit->warehouse?->name ?? '—',
            'received_at' => JalaliDate::format($unit->received_at, 'Y/m/d H:i'),
            'shipped_at' => JalaliDate::format($unit->shipped_at, 'Y/m/d H:i'),
            'inbound_receipt' => $unit->inboundReceipt?->receipt_number,
            'outbound_receipt' => $unit->outboundReceipt?->receipt_number,
            'outbound_destination' => $unit->outboundReceipt?->destination,
            'warranty_code' => $unit->warranty_code,
            'warranty_activated_at' => JalaliDate::format($unit->warranty_activated_at, 'Y/m/d H:i'),
            'warranty_customer_mobile' => $unit->warranty_customer_mobile,
            'events' => $unit->events->map(fn ($e) => [
                'type' => $e->event_type->labelFa(),
                'type_key' => $e->event_type->value,
                'at' => JalaliDate::format($e->occurred_at, 'Y/m/d H:i'),
                'user' => $e->user?->name,
                'meta' => $e->meta,
            ])->all(),
        ];
    }
}
