<?php

namespace App\Support\Warehouse;

/**
 * فونت رندر فارسی ZPL — پیش‌فرض DejaVu Sans (همان خانوادهٔ PDF، اتصال حروف با ar-php).
 */
final class PeydaRasterFont
{
    public static function resolveTtfPath(): ?string
    {
        $override = (string) config('barbin.zpl.persian_font_path', '');
        if ($override !== '' && is_file($override) && self::isUsableFont($override)) {
            return $override;
        }

        $preference = (string) config('barbin.zpl.persian_raster_font', 'dejavu');
        if ($preference === 'dejavu' || $preference === '') {
            $dejaVu = base_path('vendor/mpdf/mpdf/ttfonts/DejaVuSans.ttf');
            if (is_file($dejaVu) && self::isUsableFont($dejaVu)) {
                return $dejaVu;
            }
        }

        $derived = public_path('fonts/PeydaWeb-Regular.ttf');
        if (is_file($derived) && self::isUsableFont($derived)) {
            return $derived;
        }

        $woff2 = public_path('fonts/PeydaWebVF.woff2');
        $cache = storage_path('app/font-cache/PeydaWeb-Regular.ttf');
        if (is_file($woff2) && self::decompressWoff2To($woff2, $cache) && is_file($cache)) {
            return $cache;
        }

        return null;
    }

    private static function isUsableFont(string $path): bool
    {
        if (! function_exists('imagettfbbox')) {
            return str_ends_with(strtolower($path), '.ttf') || str_ends_with(strtolower($path), '.otf');
        }

        $box = @imagettfbbox(14, 0, $path, 'ا');

        return $box !== false;
    }

    private static function decompressWoff2To(string $woff2, string $targetTtf): bool
    {
        if (is_file($targetTtf) && filemtime($targetTtf) >= filemtime($woff2)) {
            return true;
        }

        $dir = dirname($targetTtf);
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return false;
        }

        $python = trim((string) shell_exec('command -v python3 2>/dev/null'));
        if ($python === '') {
            return is_file($targetTtf);
        }

        $cmd = escapeshellarg($python).' -m fontTools.ttLib.woff2 decompress -o '
            .escapeshellarg($targetTtf).' '.escapeshellarg($woff2).' 2>/dev/null';

        exec($cmd, $output, $code);

        return $code === 0 && is_file($targetTtf);
    }
}