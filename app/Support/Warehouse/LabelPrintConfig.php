<?php

namespace App\Support\Warehouse;

use App\Services\Warehouse\BarcodeLabelSettingsService;

/**
 * تنظیمات چاپ برچسب از ادمین (با fallback به config/barbin.php).
 */
final class LabelPrintConfig
{
    /** @return array<string, mixed> */
    public static function zpl(): array
    {
        return app(BarcodeLabelSettingsService::class)->zplOptions();
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int) (self::zpl()[$key] ?? $default);
    }

    public static function float(string $key, float $default = 0.0): float
    {
        return (float) (self::zpl()[$key] ?? $default);
    }

    public static function string(string $key, string $default = ''): string
    {
        $v = self::zpl()[$key] ?? $default;

        return is_string($v) ? $v : (string) $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::zpl()[$key] ?? $default;

        return filter_var($v, FILTER_VALIDATE_BOOL);
    }
}