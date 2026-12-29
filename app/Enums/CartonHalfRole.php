<?php

namespace App\Enums;

enum CartonHalfRole: string
{
    case Single = 'single';
    case Small = 'small';
    case Large = 'large';

    public function labelFa(?int $pieces = null): string
    {
        return match ($this) {
            self::Single => 'تک کارتن',
            self::Small => $pieces !== null ? "کارتن {$pieces} پارچه (نیمه کوچک)" : 'نیمه کوچک ست',
            self::Large => $pieces !== null ? "کارتن {$pieces} پارچه (نیمه بزرگ)" : 'نیمه بزرگ ست',
        };
    }

    /**
     * متن کوتاه روی لیبل Zebra برای ست دوکارتنی. تک‌کارتن چیزی چاپ نمی‌کند.
     */
    public function zplCartonMarkFa(): ?string
    {
        return match ($this) {
            self::Small => 'کارتن کوچک',
            self::Large => 'کارتن بزرگ',
            self::Single => null,
        };
    }
}
