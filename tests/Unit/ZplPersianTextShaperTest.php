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

    private function codePoints(string $text): string
    {
        return implode(' ', array_map(
            static fn (string $char): string => sprintf('%04X', mb_ord($char)),
            mb_str_split($text),
        ));
    }
}
