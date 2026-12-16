<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Models\CatalogProductCartonContent;
use App\Models\CatalogProductCartonContentLine;

class ProductCartonContentDefinitionService
{
    public function definitionFor(string $productCode, CartonHalfRole $halfRole): ?CatalogProductCartonContent
    {
        return CatalogProductCartonContent::query()
            ->where('product_code', $productCode)
            ->where('half_role', $halfRole)
            ->with('lines')
            ->first();
    }

    public function requireDefined(string $productCode, CartonHalfRole $halfRole): CatalogProductCartonContent
    {
        $definition = $this->definitionFor($productCode, $halfRole);
        if ($definition === null || ! $definition->isDefined()) {
            throw new \InvalidArgumentException(
                'فهرست اقلام داخل کارتن برای «'.$productCode.'» ('.$halfRole->labelFa().') تعریف نشده است. از منوی «فهرست اقلام کارتن» آن را تکمیل کنید.',
            );
        }

        return $definition;
    }

    /**
     * @param  list<array{component_name: string, quantity: int, scan_code?: ?string, sort_order?: int}>  $lines
     */
    public function syncLines(CatalogProductCartonContent $content, array $lines): void
    {
        $content->lines()->delete();

        $order = 0;
        foreach ($lines as $line) {
            $name = trim((string) ($line['component_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            CatalogProductCartonContentLine::query()->create([
                'catalog_product_carton_content_id' => $content->id,
                'component_name' => $name,
                'quantity' => max(1, (int) ($line['quantity'] ?? 1)),
                'scan_code' => filled($line['scan_code'] ?? null) ? trim((string) $line['scan_code']) : null,
                'sort_order' => $line['sort_order'] ?? $order,
            ]);
            $order++;
        }
    }

    public function ensureContentRow(string $productCode, CartonHalfRole $halfRole): CatalogProductCartonContent
    {
        return CatalogProductCartonContent::query()->firstOrCreate([
            'product_code' => $productCode,
            'half_role' => $halfRole,
        ]);
    }

    public function syncRowsFromInventoryCatalog(ProductCartonContentCatalogService $catalog): int
    {
        $created = 0;
        foreach ($catalog->rows(onlyMissing: false) as $row) {
            $exists = CatalogProductCartonContent::query()
                ->where('product_code', $row['product_code'])
                ->where('half_role', $row['half_role'])
                ->exists();
            if (! $exists) {
                CatalogProductCartonContent::query()->create([
                    'product_code' => $row['product_code'],
                    'half_role' => $row['half_role'],
                ]);
                $created++;
            }
        }

        return $created;
    }
}