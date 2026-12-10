<?php

namespace App\Services\Warehouse;

use App\Enums\CartonEventType;
use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehousePackingType;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\CartonUnitEvent;
use App\Models\CatalogProductPacking;
use App\Models\FinanceInventoryImport;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseInboundLine;
use App\Models\WarehouseInboundReceipt;
use Illuminate\Support\Facades\DB;

class CartonLabelPrintService
{
    public function __construct(
        private ProductPackingResolver $packingResolver,
        private CartonSerialGenerator $serialGenerator,
        private CartonLabelPdfGenerator $pdfGenerator,
    ) {}

    /**
     * @return array{path: string, relative: string, count: int}
     */
    public function printForFinanceImport(
        FinanceInventoryImport $import,
        User $user,
        CartonHalfRole $halfRole,
    ): array {
        $warehouse = Warehouse::central() ?? throw new \RuntimeException('انبار مرکزی تعریف نشده است.');

        $receipt = WarehouseInboundReceipt::query()->firstOrCreate(
            [
                'finance_inventory_import_id' => $import->id,
            ],
            [
                'receipt_number' => 'OPEN-'.$import->id,
                'warehouse_id' => $warehouse->id,
                'created_by' => $user->id,
                'status' => WarehouseReceiptStatus::Labeling,
                'received_at' => $import->imported_at,
                'notes' => 'موجودی اولیه از ایمپورت مالی #'.$import->id,
            ],
        );

        $import->load('lines');
        $labels = [];
        $receivedAtLabel = $import->imported_at->format('Y-m-d H:i');

        foreach ($import->lines as $line) {
            $packing = $this->packingResolver->forProductCode($line->product_code);
            $inboundLine = WarehouseInboundLine::query()->firstOrCreate(
                [
                    'warehouse_inbound_receipt_id' => $receipt->id,
                    'product_code' => $line->product_code,
                ],
                [
                    'description' => $line->description,
                    'quantity' => (int) $line->quantity,
                ],
            );

            $count = $this->countForRole($packing, $halfRole, (int) $line->quantity);
            if ($count === 0) {
                continue;
            }

            for ($i = 0; $i < $count; $i++) {
                $unit = $this->createUnit(
                    $warehouse,
                    $line->product_code,
                    $halfRole,
                    $packing,
                    $receipt,
                    $inboundLine,
                    $import,
                    $user,
                    $receivedAtLabel,
                );
                $labels[] = $this->labelPayload($unit, $packing, $receipt->receipt_number, $receivedAtLabel);
            }

            $this->bumpPrintedCounters($inboundLine, $halfRole, $count);
        }

        if ($labels === []) {
            throw new \InvalidArgumentException('برچسبی برای چاپ نیست (نوع نیمه یا تعداد را بررسی کنید).');
        }

        return $this->storePdf($labels, 'warehouse-labels/opening-'.$import->id.'-'.$halfRole->value.'-'.now()->timestamp.'.pdf');
    }

    /**
     * @return array{path: string, relative: string, count: int}
     */
    public function printForInboundLine(
        WarehouseInboundLine $line,
        User $user,
        CartonHalfRole $halfRole,
        int $quantity,
    ): array {
        $line->load('receipt.warehouse');
        $receipt = $line->receipt;
        $warehouse = $receipt->warehouse;
        $packing = $this->packingResolver->forProductCode($line->product_code);

        $count = $this->countForRole($packing, $halfRole, $quantity);
        if ($count === 0) {
            throw new \InvalidArgumentException('این کالا برای این نیمه برچسب ندارد.');
        }

        $labels = [];
        $receivedAtLabel = ($receipt->received_at ?? now())->format('Y-m-d H:i');

        DB::transaction(function () use ($count, $warehouse, $line, $halfRole, $packing, $receipt, $user, $receivedAtLabel, &$labels) {
            for ($i = 0; $i < $count; $i++) {
                $unit = $this->createUnit(
                    $warehouse,
                    $line->product_code,
                    $halfRole,
                    $packing,
                    $receipt,
                    $line,
                    null,
                    $user,
                    $receivedAtLabel,
                );
                $labels[] = $this->labelPayload($unit, $packing, $receipt->receipt_number, $receivedAtLabel);
            }
            $this->bumpPrintedCounters($line, $halfRole, $count);
            if ($receipt->status === WarehouseReceiptStatus::Draft) {
                $receipt->update(['status' => WarehouseReceiptStatus::Labeling]);
            }
        });

        return $this->storePdf($labels, 'warehouse-labels/inbound-'.$receipt->id.'-'.$line->id.'-'.$halfRole->value.'-'.now()->timestamp.'.pdf');
    }

    private function countForRole(CatalogProductPacking $packing, CartonHalfRole $halfRole, int $quantity): int
    {
        if ($packing->packing_type === WarehousePackingType::Single) {
            return $halfRole === CartonHalfRole::Single ? $quantity : 0;
        }

        return match ($halfRole) {
            CartonHalfRole::Small, CartonHalfRole::Large => $quantity,
            CartonHalfRole::Single => 0,
        };
    }

    private function createUnit(
        Warehouse $warehouse,
        string $productCode,
        CartonHalfRole $halfRole,
        CatalogProductPacking $packing,
        WarehouseInboundReceipt $receipt,
        WarehouseInboundLine $line,
        ?FinanceInventoryImport $import,
        User $user,
        string $receivedAtLabel,
    ): CartonUnit {
        if ($packing->packing_type === WarehousePackingType::Single) {
            $halfRole = CartonHalfRole::Single;
        }

        $serial = $this->serialGenerator->generate($warehouse, $halfRole);
        $unit = CartonUnit::query()->create([
            'serial' => $serial,
            'product_code' => $productCode,
            'half_role' => $halfRole,
            'warehouse_id' => $warehouse->id,
            'status' => CartonUnitStatus::InStock,
            'finance_inventory_import_id' => $import?->id,
            'warehouse_inbound_receipt_id' => $receipt->id,
            'warehouse_inbound_line_id' => $line->id,
            'received_at' => $receipt->received_at ?? now(),
        ]);

        CartonUnitEvent::query()->create([
            'carton_unit_id' => $unit->id,
            'event_type' => CartonEventType::Received,
            'warehouse_id' => $warehouse->id,
            'user_id' => $user->id,
            'warehouse_inbound_receipt_id' => $receipt->id,
            'meta' => ['receipt_number' => $receipt->receipt_number],
            'occurred_at' => now(),
        ]);

        return $unit;
    }

    private function bumpPrintedCounters(WarehouseInboundLine $line, CartonHalfRole $halfRole, int $count): void
    {
        $field = match ($halfRole) {
            CartonHalfRole::Small => 'labels_small_printed',
            CartonHalfRole::Large => 'labels_large_printed',
            CartonHalfRole::Single => 'labels_single_printed',
        };
        $line->increment($field, $count);
    }

    /**
     * @return array{serial: string, product_code: string, description: ?string, half_role: CartonHalfRole, small_pieces: ?int, large_pieces: ?int, warehouse_name: string, receipt_number: ?string, received_at: string}
     */
    private function labelPayload(CartonUnit $unit, CatalogProductPacking $packing, ?string $receiptNumber, string $receivedAt): array
    {
        $unit->load('warehouse');

        return [
            'serial' => $unit->serial,
            'product_code' => $unit->product_code,
            'description' => $this->pdfGenerator->descriptionForCode($unit->product_code, $unit->inboundReceipt?->lines()->where('product_code', $unit->product_code)->value('description')),
            'half_role' => $unit->half_role,
            'small_pieces' => $packing->small_pieces,
            'large_pieces' => $packing->large_pieces,
            'warehouse_name' => $unit->warehouse->name,
            'receipt_number' => $receiptNumber,
            'received_at' => $receivedAt,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $labels
     * @return array{path: string, relative: string, count: int}
     */
    private function storePdf(array $labels, string $relative): array
    {
        $absolute = $this->pdfGenerator->generateToStoragePath($labels, $relative);

        return ['path' => $absolute, 'relative' => $relative, 'count' => count($labels)];
    }
}