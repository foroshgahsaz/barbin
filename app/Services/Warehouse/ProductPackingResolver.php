<?php

namespace App\Services\Warehouse;

use App\Enums\WarehousePackingType;
use App\Models\CatalogProduct;
use App\Models\CatalogProductPacking;

class ProductPackingResolver
{
    /**
     * @return array{packing_type: WarehousePackingType, small_pieces: ?int, large_pieces: ?int}
     */
    public function suggestFromDescription(?string $description): array
    {
        $description = (string) $description;
        if (preg_match('/\((\d+)\s*\+\s*(\d+)\)/u', $description, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];
            $small = min($a, $b);
            $large = max($a, $b);

            return [
                'packing_type' => WarehousePackingType::TwoCarton,
                'small_pieces' => $small,
                'large_pieces' => $large,
            ];
        }

        return [
            'packing_type' => WarehousePackingType::Single,
            'small_pieces' => null,
            'large_pieces' => null,
        ];
    }

    public function forProductCode(string $productCode): CatalogProductPacking
    {
        $productCode = trim($productCode);
        $existing = CatalogProductPacking::query()->where('product_code', $productCode)->first();
        if ($existing !== null) {
            return $existing;
        }

        $description = CatalogProduct::query()->where('product_code', $productCode)->value('description');
        $suggested = $this->suggestFromDescription($description);

        return CatalogProductPacking::query()->create([
            'product_code' => $productCode,
            'packing_type' => $suggested['packing_type'],
            'small_pieces' => $suggested['small_pieces'],
            'large_pieces' => $suggested['large_pieces'],
            'confirmed' => false,
        ]);
    }

    public function packingFor(string $productCode): CatalogProductPacking
    {
        return CatalogProductPacking::query()->firstOrNew(['product_code' => $productCode]);
    }
}