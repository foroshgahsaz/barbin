<?php

namespace App\Support;

use App\Models\SalesFile;

final class SalesFileDownloadName
{
    public static function for(SalesFile $salesFile, string $extension): string
    {
        return self::fromTitle($salesFile->title, $salesFile->id, $extension);
    }

    public static function pdf(SalesFile $salesFile): string
    {
        return self::for($salesFile, 'pdf');
    }

    public static function xlsx(SalesFile $salesFile): string
    {
        return self::for($salesFile, 'xlsx');
    }

    public static function fromTitle(string $title, int $salesFileId, string $extension): string
    {
        $extension = ltrim(strtolower($extension), '.');

        $base = trim($title);
        $base = preg_replace('/[\x00-\x1F\x7F\\\\\\/:*?"<>|]/u', '-', $base) ?? '';
        $base = preg_replace('/\s+/u', ' ', $base) ?? '';
        $base = trim($base, " .-\t");

        if ($base === '') {
            return 'sales-file-'.$salesFileId.'.'.$extension;
        }

        return $base.'.'.$extension;
    }

    public static function asciiFallback(string $filename): string
    {
        $fallback = preg_replace('/[^\x20-\x7E]/', '_', $filename) ?? '';
        $fallback = preg_replace('/_+/', '_', $fallback) ?? '';

        return $fallback !== '' ? $fallback : 'download';
    }
}
