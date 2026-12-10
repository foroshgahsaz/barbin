<?php

namespace App\Enums;

enum FinanceImportPurpose: string
{
    case Opening = 'opening';
    case Periodic = 'periodic';
}