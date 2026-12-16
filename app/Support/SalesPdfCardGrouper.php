<?php

namespace App\Support;

use App\Models\SalesFileItem;

final class SalesPdfCardGrouper
{
    /**
     * @param  list<SalesFileItem>  $items
     * @param  array<string, string>  $imageMap  normalized code => absolute image path
     * @return list<array{
     *     image_path: ?string,
     *     title: string,
     *     variants: list<array{pieces: string, persons: string, price?: string, stock?: string}>
     * }>
     */
    public static function group(array $items, array $imageMap, bool $showStock = false, bool $showPrice = true): array
    {
        $entries = [];
        foreach ($items as $item) {
            $codeKey = ProductCode::normalize($item->product_code) ?? $item->product_code;
            $description = $item->description ?: (string) $item->product_code;
            $labels = SalesProductTitle::variantLabels($description);

            $entries[] = [
                'row_number' => (int) $item->row_number,
                'image_path' => $imageMap[$codeKey] ?? null,
                'family_title' => SalesProductTitle::family($description),
                'pieces' => $labels['pieces'],
                'persons' => $labels['persons'],
                'price' => $showPrice ? self::formatPrice($item) : null,
                'stock' => $showStock ? self::formatStock($item) : null,
            ];
        }

        self::propagateFamilyImages($entries);

        /** @var array<string, list<int>> $bucket */
        $bucket = [];
        foreach ($entries as $index => $entry) {
            $key = filled($entry['image_path'])
                ? 'img:'.self::imageKey($entry['image_path'])
                : 'solo:'.$index;

            $bucket[$key][] = $index;
        }

        $cards = [];
        foreach ($bucket as $indices) {
            usort($indices, fn (int $a, int $b) => $entries[$a]['row_number'] <=> $entries[$b]['row_number']);

            $variants = [];
            foreach ($indices as $i) {
                $variant = [
                    'pieces' => $entries[$i]['pieces'],
                    'persons' => $entries[$i]['persons'],
                ];
                if ($showPrice && filled($entries[$i]['price'] ?? null)) {
                    $variant['price'] = $entries[$i]['price'];
                }
                if ($showStock && isset($entries[$i]['stock'])) {
                    $variant['stock'] = $entries[$i]['stock'];
                }
                $variants[] = $variant;
            }

            $first = $entries[$indices[0]];
            $cards[] = [
                'image_path' => $first['image_path'],
                'title' => $first['family_title'],
                'variants' => $variants,
                'sort' => $first['row_number'],
            ];
        }

        usort($cards, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        foreach ($cards as &$card) {
            unset($card['sort']);
        }

        return $cards;
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    private static function propagateFamilyImages(array &$entries): void
    {
        $byFamily = [];
        foreach ($entries as $index => $entry) {
            $byFamily[$entry['family_title']][] = $index;
        }

        foreach ($byFamily as $indices) {
            $shared = null;
            foreach ($indices as $i) {
                if (filled($entries[$i]['image_path'])) {
                    $shared = $entries[$i]['image_path'];
                    break;
                }
            }

            if ($shared === null) {
                continue;
            }

            foreach ($indices as $i) {
                $entries[$i]['image_path'] = $shared;
            }
        }
    }

    private static function imageKey(string $absolutePath): string
    {
        $real = realpath($absolutePath);

        return $real !== false ? $real : $absolutePath;
    }

    private static function formatPrice(SalesFileItem $item): string
    {
        if ($item->price === null) {
            return '—';
        }

        return number_format((float) $item->price, 0, '.', ',');
    }

    private static function formatStock(SalesFileItem $item): string
    {
        $stock = StockDisplay::quantityForDisplay(
            $item->stock_quantity !== null ? (float) $item->stock_quantity : null,
            $item->stock_status,
        );

        return JalaliDate::toPersianDigits($stock);
    }

}
