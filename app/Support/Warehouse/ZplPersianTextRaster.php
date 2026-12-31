<?php

namespace App\Support\Warehouse;

/**
 * رندر متن فارسی به بیت‌مپ تک‌رنگ برای ^GFA — فونت پیش‌فرض ZPL (^A0N) از UTF-8 پشتیبانی نمی‌کند.
 */
final class ZplPersianTextRaster
{
    public function isAvailable(): bool
    {
        $path = $this->fontPath();

        return $path !== null && is_file($path) && function_exists('imagettfbbox');
    }

    /**
     * @param  'L'|'C'|'R'  $align
     * @return array{width: int, height: int, total_bytes: int, bytes_per_row: int, hex: string}|null
     */
    public function raster(
        string $text,
        int $maxWidthDots,
        int $fontSizePx,
        string $align = 'C',
        int $maxLines = 2,
        ?int $fixedBytesPerRow = null,
        bool $bold = false,
    ): ?array
    {
        $font = $this->fontPath($bold);
        $simulateBold = $bold && PeydaRasterFont::resolveBoldTtfPath() === null;
        if ($font === null || ! is_file($font) || $text === '') {
            return null;
        }

        $lines = $this->wrapLines($text, $maxWidthDots, $fontSizePx, $font, $maxLines);
        if ($lines === []) {
            return null;
        }

        $lineHeight = (int) round($fontSizePx * 1.35);
        $width = 0;
        $lineWidths = [];
        foreach ($lines as $line) {
            $visual = ZplPersianTextShaper::shape($line);
            $box = imagettfbbox($fontSizePx, 0, $font, $visual);
            if ($box === false) {
                return null;
            }
            $w = (int) abs($box[2] - $box[0]);
            $lineWidths[] = $w;
            $width = max($width, $w);
        }

        $width = min($width + 8, $maxWidthDots);
        if ($fixedBytesPerRow !== null && $fixedBytesPerRow > 0) {
            $width = min($fixedBytesPerRow * 8, $maxWidthDots);
        }
        $height = count($lines) * $lineHeight + 6;

        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            return null;
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $white);

        foreach ($lines as $i => $line) {
            $visual = ZplPersianTextShaper::shape($line);
            $box = imagettfbbox($fontSizePx, 0, $font, $visual);
            if ($box === false) {
                imagedestroy($image);

                return null;
            }
            $textW = (int) abs($box[2] - $box[0]);
            $x = match ($align) {
                'R' => $width - $textW - 4,
                'L' => 4,
                default => (int) max(4, ($width - $textW) / 2),
            };
            $y = 4 + ($i + 1) * $lineHeight - (int) round($fontSizePx * 0.25);
            imagettftext($image, $fontSizePx, 0, $x, $y, $black, $font, $visual);
            if ($simulateBold) {
                imagettftext($image, $fontSizePx, 0, $x + 1, $y, $black, $font, $visual);
            }
        }

        $bytesPerRow = $fixedBytesPerRow !== null && $fixedBytesPerRow > 0
            ? $fixedBytesPerRow
            : (int) ceil($width / 8);
        $hex = $this->imageToGfaHex($image, $width, $height, $bytesPerRow);
        imagedestroy($image);

        if ($hex === null) {
            return null;
        }

        $totalBytes = $bytesPerRow * $height;

        return [
            'width' => $width,
            'height' => $height,
            'total_bytes' => $totalBytes,
            'bytes_per_row' => $bytesPerRow,
            'hex' => $hex,
        ];
    }

    public function fieldCommand(int $x, int $y, array $raster): string
    {
        $tb = $raster['total_bytes'];
        $br = $raster['bytes_per_row'];
        $hex = $raster['hex'];

        return "^FO{$x},{$y}^GFA,{$tb},{$tb},{$br},{$hex}^FS\n";
    }

    private function fontPath(bool $bold = false): ?string
    {
        if ($bold) {
            $boldFont = PeydaRasterFont::resolveBoldTtfPath();
            if ($boldFont !== null) {
                return $boldFont;
            }
        }

        return PeydaRasterFont::resolveTtfPath();
    }

    /**
     * @return list<string>
     */
    private function wrapLines(string $text, int $maxWidthDots, int $fontSizePx, string $font, int $maxLines): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        if ($text === '') {
            return [];
        }

        $words = preg_split('/\s+/u', $text) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($this->measureTextWidth($candidate, $fontSizePx, $font) <= $maxWidthDots - 8) {
                $current = $candidate;

                continue;
            }
            if ($current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $lines[] = mb_strimwidth($word, 0, 48, '…', 'UTF-8');
                $current = '';
            }
            if (count($lines) >= $maxLines) {
                break;
            }
        }

        if ($current !== '' && count($lines) < $maxLines) {
            $lines[] = $current;
        } elseif ($current !== '' && $lines !== []) {
            $last = array_key_last($lines);
            $lines[$last] = mb_strimwidth($lines[$last].' '.$current, 0, 72, '…', 'UTF-8');
        }

        return array_values($lines);
    }

    private function measureTextWidth(string $text, int $fontSizePx, string $font): int
    {
        $visual = ZplPersianTextShaper::shape($text);
        $box = imagettfbbox($fontSizePx, 0, $font, $visual);
        if ($box === false) {
            return PHP_INT_MAX;
        }

        return (int) abs($box[2] - $box[0]);
    }

    private function imageToGfaHex(\GdImage $image, int $width, int $height, int $bytesPerRow): ?string
    {
        $hex = '';
        for ($row = 0; $row < $height; $row++) {
            for ($byteCol = 0; $byteCol < $bytesPerRow; $byteCol++) {
                $byte = 0;
                for ($bit = 0; $bit < 8; $bit++) {
                    $x = ($byteCol * 8) + $bit;
                    if ($x >= $width) {
                        continue;
                    }
                    $rgb = imagecolorat($image, $x, $row);
                    $r = ($rgb >> 16) & 0xFF;
                    if ($r < 128) {
                        $byte |= (1 << (7 - $bit));
                    }
                }
                $hex .= strtoupper(str_pad(dechex($byte), 2, '0', STR_PAD_LEFT));
            }
        }

        return $hex !== '' ? $hex : null;
    }
}