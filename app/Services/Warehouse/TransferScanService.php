<?php

namespace App\Services\Warehouse;

use App\Enums\CartonEventType;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\CartonUnitEvent;
use App\Models\User;
use App\Models\WarehouseTransferLine;
use App\Models\WarehouseTransferReceipt;
use Illuminate\Support\Facades\DB;

class TransferScanService
{
    /**
     * @return array{unit: CartonUnit, line: WarehouseTransferLine}
     */
    public function scanSerial(WarehouseTransferReceipt $receipt, string $serial, User $user): array
    {
        $serial = trim($serial);
        if ($serial === '') {
            throw new \InvalidArgumentException('سریال خالی است.');
        }

        if ($receipt->from_warehouse_id === $receipt->to_warehouse_id) {
            throw new \InvalidArgumentException('انبار مبدأ و مقصد یکسان است.');
        }

        $receipt->load('lines', 'fromWarehouse', 'toWarehouse');

        return DB::transaction(function () use ($receipt, $serial, $user) {
            $unit = CartonUnit::query()->where('serial', $serial)->lockForUpdate()->first();
            if ($unit === null) {
                throw new \InvalidArgumentException('سریال یافت نشد.');
            }

            if ($unit->status !== CartonUnitStatus::InStock) {
                throw new \InvalidArgumentException('فقط کارتن‌های موجود در انبار قابل انتقال هستند.');
            }

            if ($unit->warehouse_id !== $receipt->from_warehouse_id) {
                throw new \InvalidArgumentException('این کارتن در انبار مبدأ این حواله نیست.');
            }

            if ($unit->warehouse_outbound_receipt_id !== null) {
                throw new \InvalidArgumentException('این کارتن روی حواله خروج رزرو شده و قابل انتقال نیست.');
            }

            $line = $receipt->lines->firstWhere('product_code', $unit->product_code);
            if ($line === null) {
                throw new \InvalidArgumentException('کد کالا در خطوط حواله انتقال نیست.');
            }

            if ($line->quantity_scanned >= $line->quantity_expected) {
                throw new \InvalidArgumentException('تعداد اسکن این کد در حواله کامل است.');
            }

            $fromId = $receipt->from_warehouse_id;
            $toId = $receipt->to_warehouse_id;

            $unit->update(['warehouse_id' => $toId]);

            CartonUnitEvent::query()->create([
                'carton_unit_id' => $unit->id,
                'event_type' => CartonEventType::Transferred,
                'warehouse_id' => $toId,
                'user_id' => $user->id,
                'warehouse_transfer_receipt_id' => $receipt->id,
                'meta' => [
                    'receipt_number' => $receipt->receipt_number,
                    'from_warehouse_id' => $fromId,
                    'to_warehouse_id' => $toId,
                    'from_warehouse' => $receipt->fromWarehouse->name,
                    'to_warehouse' => $receipt->toWarehouse->name,
                ],
                'occurred_at' => now(),
            ]);

            $line->increment('quantity_scanned');

            if ($receipt->status === WarehouseReceiptStatus::Draft) {
                $receipt->update(['status' => WarehouseReceiptStatus::Labeling]);
            }

            $pending = $receipt->lines->sum(fn (WarehouseTransferLine $l) => max(0, $l->quantity_expected - $l->quantity_scanned));
            if ($pending === 0) {
                $receipt->update([
                    'status' => WarehouseReceiptStatus::Completed,
                    'transferred_at' => now(),
                ]);
            }

            return ['unit' => $unit->fresh(['warehouse', 'events']), 'line' => $line->fresh()];
        });
    }
}
