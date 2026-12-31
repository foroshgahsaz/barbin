<?php

namespace App\Enums;

enum SystemBackupTrigger: string
{
    case Manual = 'manual';
    case OutboundReceipt = 'outbound_receipt';

    public function labelFa(): string
    {
        return match ($this) {
            self::Manual => 'دستی',
            self::OutboundReceipt => 'بعد از حواله خروج',
        };
    }
}