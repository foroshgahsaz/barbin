<?php

namespace App\Support;

use RuntimeException;

final class WarehouseLabelStorage
{
    public static function put(string $relativePath, string $binary): string
    {
        $relativePath = str_replace('\\', '/', ltrim($relativePath, '/'));
        if (! str_starts_with($relativePath, 'warehouse-labels/')) {
            throw new RuntimeException('مسیر نامعتبر برای لیبل انبار.');
        }

        try {
            StoragePaths::putGeneratedFile($relativePath, $binary);

            return $relativePath;
        } catch (\Throwable $primary) {
            $fallbackDir = MpdfTempDir::path().'/warehouse-labels';
            if (! StoragePaths::ensureAbsoluteDirectory($fallbackDir)) {
                throw new RuntimeException(
                    'ذخیره PDF لیبل ممکن نشد. '.$primary->getMessage().' — php artisan barbin:storage-diagnose',
                );
            }

            $absolute = $fallbackDir.'/'.basename($relativePath);
            if (@file_put_contents($absolute, $binary) === false) {
                throw new RuntimeException(
                    'ذخیره PDF لیبل ممکن نشد. '.$primary->getMessage(),
                );
            }

            return 'mpdf-fallback://'.$absolute;
        }
    }

    public static function absolute(string $tokenPath): ?string
    {
        if (str_starts_with($tokenPath, 'mpdf-fallback://')) {
            $absolute = substr($tokenPath, strlen('mpdf-fallback://'));

            return is_file($absolute) ? $absolute : null;
        }

        try {
            $absolute = StoragePaths::absolutePath($tokenPath);

            return is_file($absolute) ? $absolute : null;
        } catch (\Throwable) {
            return null;
        }
    }
}