<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
use App\Models\CatalogProduct;
use App\Models\CatalogProductCartonContent;
use App\Models\CatalogProductPacking;
use App\Models\FinanceInventoryImport;
use App\Models\InventorySnapshot;
use App\Support\Warehouse\MotherCartonFilter;
use Illuminate\Support\Collection;

class ProductCartonContentCatalogService
{
    /**
     * @return Collection<int, array{product_code: string, description: ?string, half_role: CartonHalfRole, half_role_label: string, lines_count: int, is_defined: bool}>
     */
    public function rows(bool $onlyMissing = false): Collection
    {
        $codes = $this->distinctProductCodes();

        $rows = collect();
        foreach ($codes as $code => $description) {
            foreach ($this->halfRolesForCode($code) as $role) {
                $content = CatalogProductCartonContent::query()
                    ->where('product_code', $code)
                    ->where('half_role', $role)
                    ->withCount('lines')
                    ->first();

                $linesCount = (int) ($content?->lines_count ?? 0);
                $isDefined = $linesCount > 0;

                if ($onlyMissing && $isDefined) {
                    continue;
                }

                $rows->push([
                    'product_code' => $code,
                    'description' => $description,
                    'half_role' => $role,
                    'half_role_label' => $role->labelFa(),
                    'lines_count' => $linesCount,
                    'is_defined' => $isDefined,
                    'content_id' => $content?->id,
                ]);
            }
        }

        return $rows->sortBy(['is_defined', 'product_code', 'half_role'])->values();
    }

    /**
     * @return array<string, ?string> product_code => description
     */
    private function distinctProductCodes(): array
    {
        $map = [];

        $snapshotId = InventorySnapshot::query()->orderByDesc('recorded_at')->value('id');
        if ($snapshotId !== null) {
            foreach (\App\Models\InventorySnapshotItem::query()
                ->where('inventory_snapshot_id', $snapshotId)
                ->select(['product_code', 'description'])
                ->get() as $item) {
                if (MotherCartonFilter::isPackagingOnly($item->product_code, $item->description)) {
                    continue;
                }
                $map[$item->product_code] = $item->description ?? $map[$item->product_code] ?? null;
            }
        }

        $latestImportId = FinanceInventoryImport::query()->orderByDesc('imported_at')->value('id');
        if ($latestImportId !== null) {
            foreach (\App\Models\FinanceInventoryLine::query()
                ->where('finance_inventory_import_id', $latestImportId)
                ->select(['product_code', 'description'])
                ->get() as $line) {
                if (MotherCartonFilter::isPackagingOnly($line->product_code, $line->description)) {
                    continue;
                }
                $map[$line->product_code] = $line->description ?? $map[$line->product_code] ?? null;
            }
        }

        CatalogProduct::query()->select(['product_code', 'description'])->each(function (CatalogProduct $product) use (&$map): void {
            if (MotherCartonFilter::isPackagingOnly($product->product_code, $product->description)) {
                return;
            }
            $map[$product->product_code] = $product->description ?? $map[$product->product_code] ?? null;
        });

        return $map;
    }

    /**
     * @return list<CartonHalfRole>
     */
    public function halfRolesForCode(string $productCode): array
    {
        $packing = CatalogProductPacking::query()->where('product_code', $productCode)->first();
        if ($packing?->packing_type === WarehousePackingType::TwoCarton) {
            return [CartonHalfRole::Small, CartonHalfRole::Large];
        }

        return [CartonHalfRole::Single];
    }
}