<?php

namespace App\Services\Warehouse;

use App\Enums\CartonContentInspectionType;
use App\Enums\CartonContentStatus;
use App\Enums\CartonEventType;
use App\Enums\CartonUnitStatus;
use App\Models\CartonContentInspection;
use App\Models\CartonContentInspectionLine;
use App\Models\CartonUnit;
use App\Models\CartonUnitEvent;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

class CartonContentInspectionService
{
    public function __construct(
        private ProductCartonContentDefinitionService $definitions,
        private CartonSerialGenerator $serialGenerator,
    ) {}

    /**
     * @param  list<array{component_name: string, actual_quantity: int, removed_quantity?: int}>  $lineInputs
     * @return array{inspection: CartonContentInspection, replacement: ?CartonUnit, result: CartonContentStatus}
     */
    public function inspectAndOptionalRelabel(
        string $serial,
        CartonContentInspectionType $type,
        array $lineInputs,
        User $user,
        bool $replaceLabel,
        ?string $notes = null,
        ?string $componentScan = null,
    ): array {
        $serial = trim($serial);
        if ($serial === '') {
            throw new \InvalidArgumentException('سریال خالی است.');
        }

        if ($componentScan !== null && trim($componentScan) !== '') {
            $lineInputs = $this->applyComponentScan(trim($componentScan), $lineInputs, $serial);
        }

        return DB::transaction(function () use ($serial, $type, $lineInputs, $user, $replaceLabel, $notes) {
            $unit = CartonUnit::query()->where('serial', $serial)->lockForUpdate()->first();
            if ($unit === null) {
                throw new \InvalidArgumentException('سریال یافت نشد.');
            }

            if ($unit->status !== CartonUnitStatus::InStock) {
                throw new \InvalidArgumentException('فقط کارتن‌های موجود در انبار قابل کنترل هستند.');
            }

            if ($unit->superseded_by_carton_unit_id !== null) {
                throw new \InvalidArgumentException('این برچسب جایگزین شده است؛ سریال جدید را اسکن کنید.');
            }

            $definition = $this->definitions->requireDefined($unit->product_code, $unit->half_role);

            $bomLines = $definition->lines->values();
            if ($bomLines->isEmpty()) {
                throw new \InvalidArgumentException('فهرست اقلام خالی است.');
            }

            $normalized = $this->normalizeLineInputs($bomLines->all(), $lineInputs);
            $result = $this->resolveResult($normalized);

            $inspection = CartonContentInspection::query()->create([
                'carton_unit_id' => $unit->id,
                'user_id' => $user->id,
                'inspection_type' => $type,
                'result' => $result->value,
                'notes' => $notes,
                'occurred_at' => now(),
            ]);

            foreach ($normalized as $row) {
                CartonContentInspectionLine::query()->create([
                    'carton_content_inspection_id' => $inspection->id,
                    'component_name' => $row['component_name'],
                    'expected_quantity' => $row['expected_quantity'],
                    'actual_quantity' => $row['actual_quantity'],
                    'removed_quantity' => $row['removed_quantity'],
                ]);
            }

            CartonUnitEvent::query()->create([
                'carton_unit_id' => $unit->id,
                'event_type' => CartonEventType::ContentInspected,
                'warehouse_id' => $unit->warehouse_id,
                'user_id' => $user->id,
                'meta' => [
                    'result' => $result->value,
                    'inspection_id' => $inspection->id,
                ],
                'occurred_at' => now(),
            ]);

            $replacement = null;

            if ($replaceLabel) {
                $replacement = $this->relabeledReplacement($unit, $result, $user, $inspection);
            } else {
                $unit->update(['content_status' => $result]);
            }

            return [
                'inspection' => $inspection->fresh('lines'),
                'replacement' => $replacement,
                'result' => $result,
            ];
        });
    }

    /**
     * @param  list<array{component_name: string, actual_quantity: int, removed_quantity?: int}>  $lineInputs
     * @return list<array{component_name: string, actual_quantity: int, removed_quantity: int}>
     */
    private function applyComponentScan(string $scanCode, array $lineInputs, string $serial): array
    {
        $unit = CartonUnit::query()->where('serial', $serial)->first();
        if ($unit === null) {
            return $lineInputs;
        }

        $definition = $this->definitions->definitionFor($unit->product_code, $unit->half_role);
        $match = $definition?->lines->first(fn ($line) => $line->scan_code !== null && $line->scan_code === $scanCode);
        if ($match === null) {
            throw new \InvalidArgumentException('بارکد قلم با هیچ ردیف فهرست مطابقت ندارد.');
        }

        $found = false;
        foreach ($lineInputs as &$row) {
            if ($row['component_name'] === $match->component_name) {
                $row['actual_quantity'] = (int) ($row['actual_quantity'] ?? 0) + 1;
                $found = true;
                break;
            }
        }
        unset($row);

        if (! $found) {
            $lineInputs[] = [
                'component_name' => $match->component_name,
                'actual_quantity' => 1,
                'removed_quantity' => 0,
            ];
        }

        return $lineInputs;
    }

    /**
     * @param  list<\App\Models\CatalogProductCartonContentLine>  $bomLines
     * @param  list<array{component_name: string, actual_quantity?: int, removed_quantity?: int}>  $lineInputs
     * @return list<array{component_name: string, expected_quantity: int, actual_quantity: int, removed_quantity: int}>
     */
    private function normalizeLineInputs(array $bomLines, array $lineInputs): array
    {
        $byName = [];
        foreach ($lineInputs as $input) {
            $name = trim((string) ($input['component_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $byName[$name] = [
                'actual_quantity' => max(0, (int) ($input['actual_quantity'] ?? 0)),
                'removed_quantity' => max(0, (int) ($input['removed_quantity'] ?? 0)),
            ];
        }

        $rows = [];
        foreach ($bomLines as $bom) {
            $actual = $byName[$bom->component_name]['actual_quantity'] ?? $bom->quantity;
            $removed = $byName[$bom->component_name]['removed_quantity'] ?? 0;
            $rows[] = [
                'component_name' => $bom->component_name,
                'expected_quantity' => (int) $bom->quantity,
                'actual_quantity' => $actual,
                'removed_quantity' => $removed,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array{expected_quantity: int, actual_quantity: int, removed_quantity: int}>  $rows
     */
    private function resolveResult(array $rows): CartonContentStatus
    {
        foreach ($rows as $row) {
            if ($row['removed_quantity'] > 0 || $row['actual_quantity'] < $row['expected_quantity']) {
                return CartonContentStatus::Incomplete;
            }
        }

        return CartonContentStatus::Complete;
    }

    private function relabeledReplacement(
        CartonUnit $unit,
        CartonContentStatus $result,
        User $user,
        CartonContentInspection $inspection,
    ): CartonUnit {
        $targetWarehouse = $this->targetWarehouseFor($unit, $result);

        $unit->update([
            'status' => CartonUnitStatus::Void,
            'content_status' => $result,
        ]);

        CartonUnitEvent::query()->create([
            'carton_unit_id' => $unit->id,
            'event_type' => CartonEventType::Relabeled,
            'warehouse_id' => $unit->warehouse_id,
            'user_id' => $user->id,
            'meta' => ['reason' => 'inbound_recheck'],
            'occurred_at' => now(),
        ]);

        $unit->loadMissing('inboundReceipt');
        $serial = $this->serialGenerator->generate(
            $targetWarehouse,
            $unit->half_role,
            $unit->inboundReceipt?->receipt_number ?? ('OPEN-'.$unit->warehouse_inbound_receipt_id),
            $unit->received_at ?? now(),
        );

        $replacement = CartonUnit::query()->create([
            'serial' => $serial,
            'product_code' => $unit->product_code,
            'half_role' => $unit->half_role,
            'warehouse_id' => $targetWarehouse->id,
            'status' => CartonUnitStatus::InStock,
            'content_status' => $result,
            'finance_inventory_import_id' => $unit->finance_inventory_import_id,
            'warehouse_inbound_receipt_id' => $unit->warehouse_inbound_receipt_id,
            'warehouse_inbound_line_id' => $unit->warehouse_inbound_line_id,
            'received_at' => now(),
        ]);

        $unit->update(['superseded_by_carton_unit_id' => $replacement->id]);

        $inspection->update(['replacement_carton_unit_id' => $replacement->id]);

        CartonUnitEvent::query()->create([
            'carton_unit_id' => $replacement->id,
            'event_type' => CartonEventType::Received,
            'warehouse_id' => $targetWarehouse->id,
            'user_id' => $user->id,
            'meta' => [
                'replaced_serial' => $unit->serial,
                'content_status' => $result->value,
            ],
            'occurred_at' => now(),
        ]);

        if ($result === CartonContentStatus::Incomplete) {
            CartonUnitEvent::query()->create([
                'carton_unit_id' => $replacement->id,
                'event_type' => CartonEventType::MarkedIncomplete,
                'warehouse_id' => $targetWarehouse->id,
                'user_id' => $user->id,
                'meta' => ['from_serial' => $unit->serial],
                'occurred_at' => now(),
            ]);
        }

        return $replacement;
    }

    private function targetWarehouseFor(CartonUnit $unit, CartonContentStatus $result): Warehouse
    {
        if ($result === CartonContentStatus::Incomplete) {
            $incomplete = Warehouse::incomplete()
                ?? throw new \RuntimeException('انبار ناقصی تعریف نشده است. از مدیریت انبارها یک انبار با نوع «ناقصی» بسازید.');

            return $incomplete;
        }

        return $unit->warehouse;
    }
}