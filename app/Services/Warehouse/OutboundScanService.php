<?php

namespace App\Services\Warehouse;

use App\Enums\CartonContentStatus;
use App\Enums\CartonEventType;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehouseReceiptStatus;
use App\Enums\SystemBackupTrigger;
use App\Models\CartonUnit;
use App\Services\Maintenance\SystemBackupService;
use App\Models\CartonUnitEvent;
use App\Models\CatalogProduct;
use App\Models\User;
use App\Models\WarehouseOutboundLine;
use App\Models\WarehouseOutboundReceipt;
use Illuminate\Support\Facades\DB;

class OutboundScanService
{
    /**
     * اسکن کارتن را روی حواله رزرو می‌کند. موجودی تا دکمه پایان کم نمی‌شود.
     *
     * @return array{unit: CartonUnit, line: WarehouseOutboundLine}
     */
    public function scanSerial(WarehouseOutboundReceipt $receipt, string $serial, User $user): array
    {
        $serial = trim($serial);
        if ($serial === '') {
            throw new \InvalidArgumentException('سریال خالی است.');
        }

        return DB::transaction(function () use ($receipt, $serial, $user) {
            $receipt = WarehouseOutboundReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($receipt);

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

            if ($unit->warehouse_outbound_receipt_id !== null) {
                if ((int) $unit->warehouse_outbound_receipt_id === (int) $receipt->id) {
                    throw new \InvalidArgumentException('این کارتن قبلاً روی همین حواله اسکن شده است.');
                }

                throw new \InvalidArgumentException('این کارتن روی حواله خروج دیگری رزرو شده است.');
            }

            if ($unit->content_status === CartonContentStatus::Incomplete && ! $receipt->allowsIncompleteOutbound()) {
                throw new \InvalidArgumentException(
                    'کارتن ناقص است و بدون تأیید مدیر روی حواله قابل خروج نیست.',
                );
            }

            $line = $this->lineForScan($receipt, $unit);

            $unit->update([
                'warehouse_outbound_receipt_id' => $receipt->id,
            ]);

            CartonUnitEvent::query()->create([
                'carton_unit_id' => $unit->id,
                'event_type' => CartonEventType::OutboundReserved,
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
            if (! $receipt->lines_planned) {
                $line->increment('quantity_expected');
            }

            if ($receipt->status === WarehouseReceiptStatus::Draft) {
                $receipt->update(['status' => WarehouseReceiptStatus::Labeling]);
            }

            return ['unit' => $unit->fresh(['warehouse', 'events']), 'line' => $line->fresh()];
        });
    }

    public function removeSerial(WarehouseOutboundReceipt $receipt, string $serial, User $user): void
    {
        $serial = trim($serial);

        DB::transaction(function () use ($receipt, $serial): void {
            $receipt = WarehouseOutboundReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($receipt);

            $unit = CartonUnit::query()->where('serial', $serial)->lockForUpdate()->first();
            if ($unit === null || (int) $unit->warehouse_outbound_receipt_id !== (int) $receipt->id) {
                throw new \InvalidArgumentException('این کارتن روی این حواله نیست.');
            }

            if ($unit->status !== CartonUnitStatus::InStock) {
                throw new \InvalidArgumentException('کارتن خارج‌شده را نمی‌توان از حواله برداشت.');
            }

            $unit->update(['warehouse_outbound_receipt_id' => null]);

            CartonUnitEvent::query()
                ->where('carton_unit_id', $unit->id)
                ->where('warehouse_outbound_receipt_id', $receipt->id)
                ->where('event_type', CartonEventType::OutboundReserved)
                ->delete();

            $line = WarehouseOutboundLine::query()
                ->where('warehouse_outbound_receipt_id', $receipt->id)
                ->where('product_code', $unit->product_code)
                ->lockForUpdate()
                ->first();

            if ($line !== null) {
                $line->quantity_scanned = max(0, (int) $line->quantity_scanned - 1);
                if (! $receipt->lines_planned) {
                    $line->quantity_expected = max(0, (int) $line->quantity_expected - 1);
                }
                $line->save();

                if (! $receipt->lines_planned && (int) $line->quantity_scanned === 0) {
                    $line->delete();
                }
            }
        });
    }

    public function finish(WarehouseOutboundReceipt $receipt, User $user, ?string $driverName, ?string $vehiclePlate): WarehouseOutboundReceipt
    {
        $driverName = trim((string) $driverName);
        $vehiclePlate = trim((string) $vehiclePlate);

        if ($driverName === '' || $vehiclePlate === '') {
            throw new \InvalidArgumentException('برای صدور حواله، نام راننده و شماره ماشین لازم است.');
        }

        return DB::transaction(function () use ($receipt, $user, $driverName, $vehiclePlate) {
            $receipt = WarehouseOutboundReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($receipt);

            $units = CartonUnit::query()
                ->where('warehouse_outbound_receipt_id', $receipt->id)
                ->where('status', CartonUnitStatus::InStock)
                ->lockForUpdate()
                ->get();

            if ($units->isEmpty()) {
                throw new \InvalidArgumentException('هیچ کارتنی روی این حواله اسکن نشده است.');
            }

            $shippedAt = now();

            foreach ($units as $unit) {
                if ((int) $unit->warehouse_id !== (int) $receipt->warehouse_id) {
                    throw new \InvalidArgumentException('کارتن '.$unit->serial.' دیگر در انبار این حواله نیست.');
                }

                $unit->update([
                    'status' => CartonUnitStatus::Shipped,
                    'shipped_at' => $shippedAt,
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
                        'driver_name' => $driverName,
                        'vehicle_plate' => $vehiclePlate,
                    ]),
                    'occurred_at' => $shippedAt,
                ]);
            }

            $receipt->update([
                'driver_name' => $driverName,
                'vehicle_plate' => $vehiclePlate,
                'status' => WarehouseReceiptStatus::Completed,
                'shipped_at' => $shippedAt,
            ]);

            $fresh = $receipt->fresh(['lines', 'warehouse']);

            DB::afterCommit(function () use ($fresh, $user): void {
                app(SystemBackupService::class)->queue(
                    $user,
                    SystemBackupTrigger::OutboundReceipt,
                    $fresh,
                );

                app(\App\Services\Messengers\OutboundReceiptMessengerService::class)
                    ->queueAfterIssue($fresh, $user);
            });

            return $fresh;
        });
    }

    public function cancel(WarehouseOutboundReceipt $receipt): void
    {
        DB::transaction(function () use ($receipt): void {
            $receipt = WarehouseOutboundReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($receipt);

            $units = CartonUnit::query()
                ->where('warehouse_outbound_receipt_id', $receipt->id)
                ->where('status', CartonUnitStatus::InStock)
                ->lockForUpdate()
                ->get();

            foreach ($units as $unit) {
                $unit->update(['warehouse_outbound_receipt_id' => null]);
                CartonUnitEvent::query()
                    ->where('carton_unit_id', $unit->id)
                    ->where('warehouse_outbound_receipt_id', $receipt->id)
                    ->where('event_type', CartonEventType::OutboundReserved)
                    ->delete();
            }

            if (! $receipt->lines_planned) {
                $receipt->lines()->delete();
            } else {
                $receipt->lines()->update(['quantity_scanned' => 0]);
            }

            $receipt->update(['status' => WarehouseReceiptStatus::Cancelled]);
        });
    }

    private function assertOpen(WarehouseOutboundReceipt $receipt): void
    {
        if (! $receipt->isOpen()) {
            throw new \InvalidArgumentException('این حواله بسته شده و دیگر قابل تغییر نیست.');
        }
    }

    private function lineForScan(WarehouseOutboundReceipt $receipt, CartonUnit $unit): WarehouseOutboundLine
    {
        $line = WarehouseOutboundLine::query()
            ->where('warehouse_outbound_receipt_id', $receipt->id)
            ->where('product_code', $unit->product_code)
            ->lockForUpdate()
            ->first();

        if ($receipt->lines_planned) {
            if ($line === null) {
                throw new \InvalidArgumentException('کد کالا در خطوط حواله خروج نیست.');
            }

            if ($line->quantity_scanned >= $line->quantity_expected) {
                throw new \InvalidArgumentException('تعداد اسکن این کد در حواله کامل است.');
            }

            return $line;
        }

        if ($line !== null) {
            return $line;
        }

        $description = CatalogProduct::query()->where('product_code', $unit->product_code)->value('description');

        return WarehouseOutboundLine::query()->create([
            'warehouse_outbound_receipt_id' => $receipt->id,
            'product_code' => $unit->product_code,
            'description' => $description,
            'quantity_expected' => 0,
            'quantity_scanned' => 0,
        ]);
    }
}
