<?php

namespace App\Support;

use Intervention\Image\Laravel\Facades\Image;

final class PdfImageEmbed
{
    /**
     * مسیر مطلق JPEG برای embed در mPDF (ابعاد و کیفیت از config).
     */
    public static function absoluteForMpdf(?string $relativePath, ?int $maxWidth = null, ?int $quality = null): ?string
    {
        if (! filled($relativePath)) {
            return null;
        }

        $absolute = MediaPath::absolute((string) $relativePath);
        if ($absolute === null || ! is_readable($absolute)) {
            return null;
        }

        return self::toCatalogJpeg(
            $absolute,
            $maxWidth ?? self::catalogMaxWidth(),
            $quality ?? self::catalogQuality(),
        );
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

    /**
     * فایل اصلی بارگذاری‌شده برای PDF کاتالوگ فروش (بدون JPEG مجدد و کوچک‌سازی).
     */
    public static function absoluteOriginalForSalesCatalog(?string $relativePath): ?string
    {
        if (! filled($relativePath)) {
            return null;
        }

        if (SalesPdfGenerationContext::isMessenger()) {
            return self::absoluteForMpdf(
                $relativePath,
                (int) config('barbin.pdf.messenger.catalog_image_max_width', 1600),
                (int) config('barbin.pdf.messenger.catalog_image_quality', 88),
            );
        }

        if (! config('barbin.pdf.catalog_embed_original', true)) {
            return self::absoluteForMpdf($relativePath);
        }

        $absolute = MediaPath::absolute((string) $relativePath);
        if ($absolute === null || ! is_readable($absolute)) {
            return null;
        }

        if (self::mpdfSupportsAbsoluteImage($absolute)) {
            return $absolute;
        }

        return self::toCatalogJpeg($absolute, self::catalogNativeMaxWidth(), 95);
    }

    /**
     * @param  list<string|null>  $relativeCandidates
     */
    public static function firstEmbeddedForSalesCatalog(array $relativeCandidates): ?string
    {
        foreach ($relativeCandidates as $relative) {
            $path = self::absoluteOriginalForSalesCatalog($relative);
            if ($path !== null) {
                return $path;
            }
        }

        return null;
    }

    /**
     * اندازه نمایش همان layout فعلی (px→mm) با DPI به‌قدر کافی برای زوم روی فایل اصلی.
     *
     * @return array{width_mm: float, height_mm: float, dpi: int}
     */
    public static function layoutForSalesCard(string $absolutePath, int $displayWidthPx, int $displayHeightPx): array
    {
        $displayMaxWmm = max(1.0, $displayWidthPx / 96 * 25.4);
        $displayMaxHmm = max(1.0, $displayHeightPx / 96 * 25.4);

        $nativeW = 0;
        $nativeH = 0;
        $info = @getimagesize($absolutePath);
        if (is_array($info)) {
            $nativeW = (int) ($info[0] ?? 0);
            $nativeH = (int) ($info[1] ?? 0);
        }

        $widthMm = $displayMaxWmm;
        $heightMm = $displayMaxHmm;

        if ($nativeW > 0 && $nativeH > 0) {
            $ratio = $nativeW / $nativeH;
            $widthMm = min($displayMaxWmm, $displayMaxHmm * $ratio);
            $heightMm = $widthMm / $ratio;
            if ($heightMm > $displayMaxHmm) {
                $heightMm = $displayMaxHmm;
                $widthMm = $heightMm * $ratio;
            }
        }

        $maxDpi = SalesPdfGenerationContext::isMessenger()
            ? max(96, (int) config('barbin.pdf.messenger.catalog_max_image_dpi', 320))
            : max(96, (int) config('barbin.pdf.catalog_max_image_dpi', 1200));
        $dpi = 96;
        if ($nativeW > 0 && $widthMm > 0) {
            $dpi = (int) round($nativeW * 25.4 / $widthMm);
            $dpi = max(96, min($maxDpi, $dpi));
        }

        return [
            'width_mm' => round($widthMm, 2),
            'height_mm' => round($heightMm, 2),
            'dpi' => $dpi,
        ];
    }

    public static function logoForMpdf(string $absoluteSource): ?string
    {
        if (! is_readable($absoluteSource)) {
            return null;
        }

        $max = (int) config('barbin.pdf.catalog_logo_max_width', 320);

        return self::toCatalogJpeg($absoluteSource, $max, 78);
    }

    public static function partnerLogoForMpdf(string $absoluteSource): ?string
    {
        if (! is_readable($absoluteSource)) {
            return null;
        }

        $max = (int) config('barbin.pdf.partner_logo_max_width', 96);

        return self::toCatalogJpeg($absoluteSource, $max, 72);
    }

    public static function catalogDisplayWidthPx(): int
    {
        $ratio = (float) config('barbin.pdf.catalog_display_width_ratio', 0.92);

        return (int) round(self::catalogMaxWidth() * max(0.5, min(1.0, $ratio)));
    }

    public static function catalogDisplayHeightPx(): int
    {
        $ratio = (float) config('barbin.pdf.catalog_display_height_ratio', 0.82);

        return (int) round(self::catalogDisplayWidthPx() * max(0.5, min(1.2, $ratio)));
    }

    public static function dataUriFromAbsolute(?string $absolutePath): ?string
    {
        if (! filled($absolutePath) || ! is_readable($absolutePath)) {
            return null;
        }

        $mime = mime_content_type($absolutePath) ?: 'image/jpeg';
        if (! str_starts_with($mime, 'image/')) {
            $mime = 'image/jpeg';
        }

        $binary = @file_get_contents($absolutePath);
        if ($binary === false || $binary === '') {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($binary);
    }

    private static function catalogMaxWidth(): int
    {
        return max(200, (int) config('barbin.pdf.catalog_image_max_width', 960));
    }

    private static function catalogNativeMaxWidth(): int
    {
        return max(self::catalogMaxWidth(), 4096);
    }

    private static function mpdfSupportsAbsoluteImage(string $absolute): bool
    {
        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true);
    }

    private static function catalogQuality(): int
    {
        $q = (int) config('barbin.pdf.catalog_image_quality', 90);

        return max(55, min(98, $q));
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
            return self::fallbackSource($sourceAbsolute, $maxWidth);
        }
    }

    private static function fallbackSource(string $sourceAbsolute, int $maxWidth): ?string
    {
        if (! is_readable($sourceAbsolute)) {
            return null;
        }

        $ext = strtolower(pathinfo($sourceAbsolute, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg'], true) && @filesize($sourceAbsolute) <= 900_000) {
            return $sourceAbsolute;
        }

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $binary = @file_get_contents($sourceAbsolute);
            if ($binary === false) {
                return null;
            }
            $gd = @imagecreatefromstring($binary);
            if ($gd === false) {
                return null;
            }
            $w = imagesx($gd);
            $h = imagesy($gd);
            if ($w > $maxWidth) {
                $ratio = $maxWidth / $w;
                $nw = $maxWidth;
                $nh = max(1, (int) round($h * $ratio));
                $scaled = imagecreatetruecolor($nw, $nh);
                imagecopyresampled($scaled, $gd, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($gd);
                $gd = $scaled;
            }
            $dir = MpdfTempDir::path();
            $target = $dir.'/pdf_gd_'.md5($sourceAbsolute).'.jpg';
            if (@imagejpeg($gd, $target, self::catalogQuality())) {
                imagedestroy($gd);

                return is_readable($target) ? $target : null;
            }
            imagedestroy($gd);
        }

        return in_array($ext, ['jpg', 'jpeg', 'png'], true) ? $sourceAbsolute : null;
    }
}
