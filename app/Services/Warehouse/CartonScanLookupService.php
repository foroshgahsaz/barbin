<?php

namespace App\Services\Warehouse;

use App\Models\CartonUnit;
use App\Models\CatalogProduct;
use App\Models\CatalogProductPacking;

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
        $pieces = match ($unit->half_role->value) {
            'small' => $packing?->small_pieces,
            'large' => $packing?->large_pieces,
            default => null,
        };

        return [
            'serial' => $unit->serial,
            'product_code' => $unit->product_code,
            'description' => $description,
            'half_role' => $unit->half_role->labelFa($pieces),
            'status' => $unit->status->value,
            'warehouse' => $unit->warehouse->name,
            'received_at' => $unit->received_at?->toDateTimeString(),
            'shipped_at' => $unit->shipped_at?->toDateTimeString(),
            'inbound_receipt' => $unit->inboundReceipt?->receipt_number,
            'outbound_receipt' => $unit->outboundReceipt?->receipt_number,
            'warranty_code' => $unit->warranty_code,
            'warranty_activated_at' => $unit->warranty_activated_at?->toDateTimeString(),
            'warranty_customer_mobile' => $unit->warranty_customer_mobile,
            'events' => $unit->events->map(fn ($e) => [
                'type' => $e->event_type->labelFa(),
                'at' => $e->occurred_at->toDateTimeString(),
                'user' => $e->user?->name,
                'meta' => $e->meta,
            ])->all(),
        ];
    }
}