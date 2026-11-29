<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class MediaPath
{
    /**
     * @return list<string>
     */
    public static function disksToTry(): array
    {
        return ['public', 'barbin', 'local'];
    }

    /**
     * برخی فایل‌های قدیمی فقط زیر storage/app/product-images هستند (بدون public/).
     *
     * @return list<string> مسیرهای نسبی برای جستجو
     */
    public static function candidateRelativePaths(string $relativePath): array
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        $candidates = [$relativePath];

        if (str_starts_with($relativePath, 'product-images/')) {
            $candidates[] = 'public/'.$relativePath;
        }

        return array_values(array_unique($candidates));
    }

    public static function exists(string $relativePath): bool
    {
        return self::absolute($relativePath) !== null;
    }

    public static function absolute(string $relativePath): ?string
    {
        foreach (self::candidateRelativePaths($relativePath) as $candidate) {
            foreach (self::disksToTry() as $disk) {
                if (Storage::disk($disk)->exists($candidate)) {
                    return Storage::disk($disk)->path($candidate);
                }
            }
        }

        return null;
    }

    public static function publicUrl(string $relativePath): ?string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');

        if (Storage::disk('public')->exists($relativePath)) {
            return Storage::disk('public')->url($relativePath);
        }

        return null;
    }

    public static function browserUrl(?string $relativePath): ?string
    {
        if (! filled($relativePath)) {
            return null;
        }

        $relativePath = ltrim(str_replace('\\', '/', (string) $relativePath), '/');

        if (self::exists($relativePath)) {
            $publicUrl = self::publicUrl($relativePath);
            if ($publicUrl !== null) {
                return $publicUrl;
            }

            return url('/storage/'.$relativePath);
        }

        return null;
    }

    public static function storeDisk(): string
    {
        return 'public';
    }
}