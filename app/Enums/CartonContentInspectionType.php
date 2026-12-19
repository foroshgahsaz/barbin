<?php

namespace App\Enums;

enum CartonContentInspectionType: string
{
    case Opening = 'opening';
    case InboundRecheck = 'inbound_recheck';
    case Adhoc = 'adhoc';

    public function labelFa(): string
    {
        return match ($this) {
            self::Opening => 'موجودی اولیه / چاپ اول',
            self::InboundRecheck => 'ورود مجدد و جایگزینی برچسب',
            self::Adhoc => 'کنترل موردی',
        };
    }
}