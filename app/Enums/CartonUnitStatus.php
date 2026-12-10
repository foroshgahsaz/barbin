<?php

namespace App\Enums;

enum CartonUnitStatus: string
{
    case InStock = 'in_stock';
    case Shipped = 'shipped';
    case Void = 'void';
}