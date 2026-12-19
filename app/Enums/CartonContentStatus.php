<?php

namespace App\Enums;

enum CartonContentStatus: string
{
    case Unchecked = 'unchecked';
    case Complete = 'complete';
    case Incomplete = 'incomplete';

    public function labelFa(): string
    {
        return match ($this) {
            self::Unchecked => 'کنترل نشده',
            self::Complete => 'کامل',
            self::Incomplete => 'ناقص',
        };
    }
}