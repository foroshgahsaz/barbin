<?php

namespace App\Enums;

enum CartonUnitStatus: string
{
    case InStock = 'in_stock';
    case Shipped = 'shipped';
    case Void = 'void';

    public function labelFa(): string
    {
        return match ($this) {
            self::InStock => 'موجود',
            self::Shipped => 'خارج‌شده',
            self::Void => 'باطل',
        };
    }
}
