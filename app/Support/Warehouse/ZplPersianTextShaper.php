<?php

namespace App\Support\Warehouse;

/**
 * اتصال حروف فارسی/عربی برای رندر GD (بدون این، حروف جدا چاپ می‌شوند: پ ا ر س).
 */
final class ZplPersianTextShaper
{
    private static ?object $arabicGlyphs = null;

    public static function isAvailable(): bool
    {
        return class_exists(\ArPHP\I18N\Arabic::class);
    }

    public static function shape(string $text): string
    {
        $text = trim($text);
        if ($text === '' || ! self::containsArabicScript($text)) {
            return $text;
        }

        if (! self::isAvailable()) {
            return $text;
        }

        try {
            if (self::$arabicGlyphs === null) {
                self::$arabicGlyphs = new \ArPHP\I18N\Arabic('Glyphs');
            }

            /** @var \ArPHP\I18N\Arabic $arabic */
            $arabic = self::$arabicGlyphs;
            $shaped = $arabic->utf8Glyphs($text, 512, true);

            return is_string($shaped) && $shaped !== '' ? $shaped : $text;
        } catch (\Throwable) {
            return $text;
        }
    }

    public static function containsArabicScript(string $text): bool
    {
        return (bool) preg_match('/\p{Arabic}/u', $text);
    }
}