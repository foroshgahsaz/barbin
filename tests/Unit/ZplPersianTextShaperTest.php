<?php

namespace Tests\Unit;

use App\Support\Warehouse\ZplPersianTextShaper;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ZplPersianTextShaperTest extends TestCase
{
    public function test_shapes_persian_when_ar_php_available(): void
    {
        if (! ZplPersianTextShaper::isAvailable()) {
            $this->markTestSkipped('ar-php not installed');
        }

        $shaped = ZplPersianTextShaper::shape('پارس اوپال');
        $this->assertNotSame('پ ا ر س', $shaped);
        $this->assertStringNotContainsString('پ ا ر س', mb_substr($shaped, 0, 8));
    }

    /**
     * خروجی به ترتیب دیداری (چپ به راست) است؛ هر حرف باید فرم متصل خودش را بگیرد.
     */
    #[DataProvider('persianOnlyLetterWords')]
    public function test_persian_only_letters_join_their_neighbours(string $word, string $expectedVisualCodePoints): void
    {
        $this->assertSame($expectedVisualCodePoints, $this->codePoints(ZplPersianTextShaper::shape($word)));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function persianOnlyLetterWords(): array
    {
        return [
            'ی after non-joiner, before ن (لورین)' => ['لورین', 'FEE6 FBFE 0631 FEEE FEDF'],
            'ی medial-position after ز (رمزینه)' => ['رمزینه', 'FEEA FEE8 FBFE FEB0 FEE3 0631'],
            'ی final + گ initial (گارانتی)' => ['گارانتی', 'FBFD FE98 FEE7 0627 0631 FE8E FB94'],
            'ک initial + ی medial (کنید)' => ['کنید', 'FEAA FBFF FEE8 FB90'],
            'چ initial + ی medial and final (چینی)' => ['چینی', 'FBFD FEE8 FBFF FB7C'],
            'ژ joins previous letter only (مژه)' => ['مژه', '0647 FB8B FEE3'],
        ];
    }

    public function test_line_starting_with_persian_only_letter_keeps_right_to_left_word_order(): void
    {
        $shaped = ZplPersianTextShaper::shape('کنید را');

        $this->assertSame('0627 0631 0020 FEAA FBFF FEE8 FB90', $this->codePoints($shaped));
    }

    /**
     * عدد همیشه چپ‌به‌راست خوانده می‌شود، پس در خروجی دیداری هم به همان ترتیب ورودی می‌ماند.
     */
    #[DataProvider('numbersInPersianText')]
    public function test_digits_are_printed_as_persian_digits_in_reading_order(string $text, string $expectedNumber): void
    {
        $shaped = ZplPersianTextShaper::shape($text);

        $this->assertStringContainsString($expectedNumber, $shaped);
        $this->assertDoesNotMatchRegularExpression('/[0-9\x{0660}-\x{0669}]/u', $shaped);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function numbersInPersianText(): array
    {
        return [
            'latin digits' => ['لورین 29 پارچه', '۲۹'],
            'arabic-indic digits' => ["لورین \u{0662}\u{0669} پارچه", '۲۹'],
            'persian digits stay as typed' => ['لورین ۲۹ پارچه', '۲۹'],
            'number at end of line' => ['طرح پرهام کد 526', '۵۲۶'],
            'date keeps its parts in order' => ['تاریخ ورود 1404/10/07', '۱۴۰۴/۱۰/۰۷'],
            'decimal keeps its parts in order' => ['ظرفیت 2.5 لیتر', '۲.۵'],
        ];
    }

    public function test_number_sits_between_its_neighbouring_words(): void
    {
        $shaped = ZplPersianTextShaper::shape('کد 526 را');

        $this->assertSame('0627 0631 0020 06F5 06F2 06F6 0020 FEAA FB90', $this->codePoints($shaped));
    }

    public function test_number_at_end_of_line_keeps_the_space_before_it(): void
    {
        $shaped = ZplPersianTextShaper::shape('کد 526');

        $this->assertSame('06F5 06F2 06F6 0020 FEAA FB90', $this->codePoints($shaped));
    }

    private function codePoints(string $text): string
    {
        return implode(' ', array_map(
            static fn (string $char): string => sprintf('%04X', mb_ord($char)),
            mb_str_split($text),
        ));
    }
}
