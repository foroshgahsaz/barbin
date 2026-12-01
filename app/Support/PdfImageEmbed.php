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
        return (int) round(self::catalogMaxWidth() * 0.48);
    }

    public static function catalogDisplayHeightPx(): int
    {
        return (int) round(self::catalogDisplayWidthPx() * 0.68);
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
