<?php

namespace App\Support;

use App\Models\SystemSetting;

final class PdfBrandingLogos
{
    /**
     * @return list<string> storage-relative paths
     */
    public static function partnerPathsFromSetting(): array
    {
        $raw = SystemSetting::getValue('branding', 'partner_logos');

        return self::normalizePathList($raw);
    }

    /**
     * @return list<string> absolute paths ready for mPDF img src
     */
    public static function partnerAbsolutesForMpdf(): array
    {
        $out = [];

        foreach (self::partnerPathsFromSetting() as $relative) {
            $absolute = MediaPath::absolute($relative);
            if ($absolute === null || ! is_readable($absolute)) {
                continue;
            }
            $embed = PdfImageEmbed::partnerLogoForMpdf($absolute);
            if ($embed !== null) {
                $out[] = $embed;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    public static function normalizePathList(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [$raw];
        }

        if (! is_array($raw)) {
            return [];
        }

        $paths = [];
        foreach ($raw as $item) {
            if (is_array($item)) {
                $item = $item[0] ?? null;
            }
            if (! is_string($item) || trim($item) === '') {
                continue;
            }
            $paths[] = trim(str_replace('\\', '/', $item));
        }

        return array_values(array_unique($paths));
    }
}
