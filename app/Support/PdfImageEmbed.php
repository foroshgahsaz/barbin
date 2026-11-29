<?php

namespace App\Support;

use Intervention\Image\Laravel\Facades\Image;

final class PdfImageEmbed
{
    /**
     * مسیر مطلق JPEG کوچک‌شده برای embed در mPDF (کاهش حجم PDF).
     */
    public static function absoluteForMpdf(?string $relativePath): ?string
    {
        if (! filled($relativePath)) {
            return null;
        }

        $absolute = MediaPath::absolute((string) $relativePath);
        if ($absolute === null || ! is_readable($absolute)) {
            return null;
        }

        return self::toCatalogJpeg($absolute, self::catalogMaxWidth(), self::catalogQuality());
    }

    /**
     * @param  list<string|null>  $relativeCandidates
     */
    public static function firstEmbedded(array $relativeCandidates): ?string
    {
        foreach ($relativeCandidates as $relative) {
            $path = self::absoluteForMpdf($relative);
            if ($path !== null) {
                return $path;
            }
        }

        return null;
    }

    public static function logoForMpdf(string $absoluteSource): ?string
    {
        if (! is_readable($absoluteSource)) {
            return null;
        }

        $max = (int) config('barbin.pdf.catalog_logo_max_width', 320);

        return self::toCatalogJpeg($absoluteSource, $max, 78);
    }

    public static function catalogDisplayWidthPx(): int
    {
        return (int) round(self::catalogMaxWidth() * 0.48);
    }

    public static function catalogDisplayHeightPx(): int
    {
        return (int) round(self::catalogDisplayWidthPx() * 0.68);
    }

    private static function catalogMaxWidth(): int
    {
        return max(120, (int) config('barbin.pdf.catalog_image_max_width', 380));
    }

    private static function catalogQuality(): int
    {
        $q = (int) config('barbin.pdf.catalog_image_quality', 68);

        return max(40, min(92, $q));
    }

    private static function toCatalogJpeg(string $sourceAbsolute, int $maxWidth, int $quality): ?string
    {
        $dir = MpdfTempDir::path();
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $target = $dir.'/pdf_cat_'
            .md5($sourceAbsolute.'|'.$maxWidth.'|'.$quality)
            .'.jpg';

        if (is_file($target) && filemtime($target) >= filemtime($sourceAbsolute)) {
            return $target;
        }

        try {
            $image = Image::read($sourceAbsolute);
            $w = $image->width();
            if ($w > $maxWidth) {
                $image->scaleDown(width: $maxWidth);
            }
            $image->toJpeg($quality)->save($target);

            return is_readable($target) ? $target : null;
        } catch (\Throwable) {
            return null;
        }
    }
}