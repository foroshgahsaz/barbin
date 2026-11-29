<?php

namespace App\Support;

use App\Models\CatalogProduct;
use App\Models\ProductImage;
use App\Models\ProductImageCode;
use App\Models\SalesFileItem;

final class ProductImageLookup
{
    /**
     * @param  list<string>  $productCodes
     * @return array<string, string> normalized_code => absolute jpeg path for mPDF
     */
    public static function mapForCodes(array $productCodes): array
    {
        $normalized = [];
        foreach ($productCodes as $raw) {
            $code = ProductCode::normalize($raw);
            if ($code !== null) {
                $normalized[$code] = true;
            }
        }

        $codes = array_keys($normalized);
        if ($codes === []) {
            return [];
        }

        $byVariant = self::buildCatalogEmbedIndex();

        $map = [];
        foreach ($codes as $code) {
            foreach (ProductCode::lookupVariants($code) as $variant) {
                if (isset($byVariant[$variant])) {
                    $map[$code] = $byVariant[$variant];
                    break;
                }
            }
        }

        $missing = array_diff($codes, array_keys($map));
        if ($missing !== []) {
            $links = ProductImageCode::query()
                ->whereIn('product_code', $missing)
                ->with('image')
                ->get();

            foreach ($links as $link) {
                $code = ProductCode::normalize($link->product_code);
                if ($code === null || isset($map[$code])) {
                    continue;
                }
                $embed = self::embedFromImage($link->image);
                if ($embed !== null) {
                    $map[$code] = $embed;
                }
            }
        }

        return $map;
    }

    /**
     * @param  iterable<int, SalesFileItem>  $items
     * @return array<string, string>
     */
    public static function mapForSalesItems(iterable $items): array
    {
        $itemsList = $items instanceof \Traversable ? iterator_to_array($items) : (array) $items;
        $codes = collect($itemsList)->pluck('product_code')->all();
        $map = self::mapForCodes($codes);

        foreach ($itemsList as $item) {
            $code = ProductCode::normalize($item->product_code) ?? $item->product_code;
            if (isset($map[$code])) {
                continue;
            }

            $description = trim((string) ($item->description ?? ''));
            if ($description === '') {
                continue;
            }

            $catalog = CatalogProduct::query()
                ->whereNotNull('product_image_id')
                ->where('description', $description)
                ->with('image')
                ->first();

            if ($catalog === null) {
                continue;
            }

            $embed = self::embedFromImage($catalog->image);
            if ($embed !== null) {
                $map[$code] = $embed;
            }
        }

        foreach ($itemsList as $item) {
            $code = ProductCode::normalize($item->product_code) ?? $item->product_code;
            if (isset($map[$code])) {
                continue;
            }

            if (self::resolveStatus($code) !== 'NOT_IN_CATALOG') {
                continue;
            }

            $fuzzy = self::fuzzyEmbedForCode($code);
            if ($fuzzy !== null) {
                $map[$code] = $fuzzy;
            }
        }

        return $map;
    }

    public static function resolveStatus(string $productCode): string
    {
        $norm = ProductCode::normalize($productCode) ?? $productCode;
        $catalog = CatalogProduct::query()->where('product_code', $norm)->first();

        if ($catalog === null) {
            foreach (ProductCode::lookupVariants($norm) as $variant) {
                $alt = CatalogProduct::query()->where('product_code', $variant)->first();
                if ($alt !== null) {
                    $catalog = $alt;
                    break;
                }
            }
        }

        if ($catalog === null) {
            return 'NOT_IN_CATALOG';
        }

        if ($catalog->product_image_id === null) {
            return 'QUEUE_NO_IMAGE';
        }

        $catalog->loadMissing('image');
        $embed = self::embedFromImage($catalog->image);

        return $embed !== null ? 'HAS_IMAGE' : 'IMAGE_FILE_MISSING';
    }

    private static function fuzzyEmbedForCode(string $code): ?string
    {
        $needle = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($needle) < 8) {
            return null;
        }

        $bestEmbed = null;
        $bestScore = 0.0;

        $products = CatalogProduct::query()
            ->whereNotNull('product_image_id')
            ->with('image')
            ->get();

        foreach ($products as $product) {
            $hay = preg_replace('/\D/', '', $product->product_code) ?? '';
            if ($hay === '') {
                continue;
            }

            similar_text($needle, $hay, $pct);

            if (strlen($needle) >= 9 && strlen($hay) >= 9 && substr($needle, -9) === substr($hay, -9)) {
                $pct = max($pct, 90.0);
            }

            if ($pct > $bestScore && $pct >= 96.0) {
                $embed = self::embedFromImage($product->image);
                if ($embed !== null) {
                    $bestScore = $pct;
                    $bestEmbed = $embed;
                }
            }
        }

        return $bestEmbed;
    }

    /**
     * @return array<string, string> variant => absolute path
     */
    private static function buildCatalogEmbedIndex(): array
    {
        $index = [];

        $catalog = CatalogProduct::query()
            ->whereNotNull('product_image_id')
            ->with('image')
            ->get();

        foreach ($catalog as $product) {
            $embed = self::embedFromImage($product->image);
            if ($embed === null) {
                continue;
            }
            foreach (ProductCode::lookupVariants($product->product_code) as $variant) {
                $index[$variant] ??= $embed;
            }
        }

        return $index;
    }

    private static function embedFromImage(?ProductImage $image): ?string
    {
        if ($image === null || ! $image->is_active) {
            return null;
        }

        $candidates = array_values(array_filter([
            $image->thumbnail_path,
            $image->file_path,
        ]));

        $embedded = PdfImageEmbed::firstEmbedded($candidates);
        if ($embedded !== null) {
            return $embedded;
        }

        foreach ($candidates as $relative) {
            $absolute = MediaPath::absolute($relative);
            if ($absolute !== null && is_readable($absolute)) {
                $retry = PdfImageEmbed::absoluteForMpdf($relative);

                return $retry ?? $absolute;
            }
        }

        return null;
    }
}