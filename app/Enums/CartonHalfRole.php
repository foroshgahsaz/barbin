<?php

namespace App\Enums;

enum CartonHalfRole: string
{
    case Single = 'single';
    case Small = 'small';
    case Large = 'large';
    case Part1 = 'part_1';
    case Part2 = 'part_2';
    case Part3 = 'part_3';

    public function labelFa(?int $pieces = null): string
    {
        return match ($this) {
            self::Single => 'تک کارتن',
            self::Small => $pieces !== null ? "کارتن {$pieces} پارچه — ".self::faDigit(1) : 'کارتن '.self::faDigit(1).' ست',
            self::Large => $pieces !== null ? "کارتن {$pieces} پارچه — ".self::faDigit(2) : 'کارتن '.self::faDigit(2).' ست',
            self::Part1 => 'کارتن '.self::faDigit(1).' (ست سه‌تایی)',
            self::Part2 => 'کارتن '.self::faDigit(2).' (ست سه‌تایی)',
            self::Part3 => 'کارتن '.self::faDigit(3).' (ست سه‌تایی)',
        };
    }

    /**
     * شماره کارتن داخل ست (۱، ۲ یا ۳) برای چاپ روی لیبل.
     */
    public function cartonIndexInSet(): int
    {
        return match ($this) {
            self::Single, self::Small, self::Part1 => 1,
            self::Large, self::Part2 => 2,
            self::Part3 => 3,
        };
    }

    /**
     * متن روی لیبل Zebra (نزدیک بارکد و در شرح) وقتی «نوع کارتن» در تنظیمات روشن است.
     */
    public function zplCartonMarkFa(): string
    {
        return 'کارتن '.self::faDigit($this->cartonIndexInSet());
    }

    private static function faDigit(int $n): string
    {
        $latin = (string) $n;
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

        return str_replace(range('0', '9'), $persian, $latin);
    }
}
