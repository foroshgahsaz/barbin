<?php

namespace App\Support\Warehouse;

/**
 * اتصال حروف فارسی/عربی برای رندر GD (بدون این، حروف جدا چاپ می‌شوند: پ ا ر س).
 */
final class ZplPersianTextShaper
{
    /**
     * ar-php فقط U+0600–U+067F را متن عربی تشخیص می‌دهد؛ حروف فارسیِ بیرون از این بازه
     * رشته را می‌شکنند، خودشان جدا چاپ می‌شوند و حروف کناری هم به آن‌ها نمی‌چسبند.
     * هر کدام پیش از شکل‌دهی با یک نویسهٔ بلااستفاده در همان بازه جایگزین می‌شود که
     * فرم‌های اتصالش (جدا، آخر، اول، وسط) فرم‌های همان حرف فارسی است.
     *
     * @var array<string, array{stand_in: string, forms: string, joins_next: bool}>
     */
    private const PERSIAN_ONLY_LETTERS = [
        "\u{06CC}" => ['stand_in' => "\u{063D}", 'forms' => 'FBFCFBFDFBFEFBFF', 'joins_next' => true],  // ی
        "\u{06A9}" => ['stand_in' => "\u{063B}", 'forms' => 'FB8EFB8FFB90FB91', 'joins_next' => true],  // ک
        "\u{06AF}" => ['stand_in' => "\u{063C}", 'forms' => 'FB92FB93FB94FB95', 'joins_next' => true],  // گ
        "\u{0686}" => ['stand_in' => "\u{063E}", 'forms' => 'FB7AFB7BFB7CFB7D', 'joins_next' => true],  // چ
        "\u{0698}" => ['stand_in' => "\u{063F}", 'forms' => 'FB8AFB8BFB8AFB8B', 'joins_next' => false], // ژ
    ];

    private static ?\ArPHP\I18N\Arabic $arabicGlyphs = null;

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
            // فاصلهٔ انتهایی: ar-php فاصلهٔ پیش از عدد/لاتینِ آخر خط را به لبهٔ چپ می‌برد و عدد به
            // کلمهٔ قبلش می‌چسبد؛ با یک فاصله بعد از آن، فاصلهٔ سرگردان همین فاصلهٔ اضافه است و trim می‌شود.
            $logical = self::withStandIns(self::withPersianDigits($text)).' ';
            $shaped = trim((string) self::glyphs()->utf8Glyphs($logical, 512, false));

            return $shaped !== '' ? $shaped : $text;
        } catch (\Throwable) {
            return $text;
        }
    }

    public static function containsArabicScript(string $text): bool
    {
        return (bool) preg_match('/\p{Arabic}/u', $text);
    }

    private static function glyphs(): \ArPHP\I18N\Arabic
    {
        if (self::$arabicGlyphs === null) {
            $arabic = new \ArPHP\I18N\Arabic('Glyphs');
            foreach (self::PERSIAN_ONLY_LETTERS as $letter) {
                $arabic->addGlyphs($letter['stand_in'], $letter['forms'], $letter['joins_next'], true);
            }
            self::$arabicGlyphs = $arabic;
        }

        return self::$arabicGlyphs;
    }

    /**
     * ارقام لاتین و عربی پیش از شکل‌دهی فارسی می‌شوند، نه بعد از آن: ar-php ارقام عربی را
     * برعکس می‌چیند و اجزای عددِ لاتین (مثل 1404/10/07) را جابه‌جا می‌کند، ولی ارقام فارسی
     * بیرون از بازهٔ آن‌اند و عدد دست‌نخورده و به ترتیب خواندن رد می‌شود.
     */
    private static function withPersianDigits(string $text): string
    {
        $map = [];
        for ($digit = 0; $digit <= 9; $digit++) {
            $persian = mb_chr(0x06F0 + $digit);
            $map[(string) $digit] = $persian;
            $map[mb_chr(0x0660 + $digit)] = $persian;
        }

        return strtr($text, $map);
    }

    private static function withStandIns(string $text): string
    {
        return strtr($text, array_map(
            static fn (array $letter): string => $letter['stand_in'],
            self::PERSIAN_ONLY_LETTERS,
        ));
    }
}
