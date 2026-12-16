<?php

namespace App\Services\Warehouse;

use App\Enums\CartonContentStatus;
use App\Enums\CartonEventType;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\CartonUnitEvent;
use App\Models\User;
use App\Models\WarehouseOutboundLine;
use App\Models\WarehouseOutboundReceipt;
use Illuminate\Support\Facades\DB;

class OutboundScanService
{
    /**
     * @return array{unit: CartonUnit, line: WarehouseOutboundLine}
     */
    public function scanSerial(WarehouseOutboundReceipt $receipt, string $serial, User $user): array
    {
        $serial = trim($serial);
        if ($serial === '') {
            throw new \InvalidArgumentException('سریال خالی است.');
        }

        $receipt->load('lines', 'warehouse');

        return DB::transaction(function () use ($receipt, $serial, $user) {
            $unit = CartonUnit::query()->where('serial', $serial)->lockForUpdate()->first();
            if ($unit === null) {
                throw new \InvalidArgumentException('سریال یافت نشد.');
            }

            if ($unit->status !== CartonUnitStatus::InStock) {
                throw new \InvalidArgumentException('این کارتن در انبار نیست (قبلاً خارج شده).');
            }

            if ($unit->warehouse_id !== $receipt->warehouse_id) {
                throw new \InvalidArgumentException('این کارتن در انبار این حواله خروج نیست.');
            }

            if ($unit->content_status === CartonContentStatus::Incomplete && ! $receipt->allowsIncompleteOutbound()) {
                throw new \InvalidArgumentException(
                    'کارتن ناقص است و بدون تأیید مدیر روی حواله قابل خروج نیست.',
                );
            }

            $line = $receipt->lines->firstWhere('product_code', $unit->product_code);
            if ($line === null) {
                throw new \InvalidArgumentException('کد کالا در خطوط حواله خروج نیست.');
            }

            if ($line->quantity_scanned >= $line->quantity_expected) {
                throw new \InvalidArgumentException('تعداد اسکن این کد در حواله کامل است.');
            }

            $unit->update([
                'status' => CartonUnitStatus::Shipped,
                'warehouse_outbound_receipt_id' => $receipt->id,
                'shipped_at' => now(),
            ]);

            CartonUnitEvent::query()->create([
                'carton_unit_id' => $unit->id,
                'event_type' => CartonEventType::Shipped,
                'warehouse_id' => $receipt->warehouse_id,
                'user_id' => $user->id,
                'warehouse_outbound_receipt_id' => $receipt->id,
                'meta' => array_filter([
                    'receipt_number' => $receipt->receipt_number,
                    'destination' => $receipt->destination,
                ]),
                'occurred_at' => now(),
            ]);

            $line->increment('quantity_scanned');

            if ($receipt->status === WarehouseReceiptStatus::Draft) {
                $receipt->update(['status' => WarehouseReceiptStatus::Labeling]);
            }

            $pending = $receipt->lines->sum(fn (WarehouseOutboundLine $l) => max(0, $l->quantity_expected - $l->quantity_scanned));
            if ($pending === 0) {
                $receipt->update([
                    'status' => WarehouseReceiptStatus::Completed,
                    'shipped_at' => now(),
                ]);
            }

            return ['unit' => $unit->fresh(['warehouse', 'events']), 'line' => $line->fresh()];
        });
    }
}