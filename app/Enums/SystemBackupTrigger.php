<?php

namespace App\Enums;

enum SystemBackupTrigger: string
{
    case Manual = 'manual';
    case OutboundReceipt = 'outbound_receipt';
    case ScheduledDatabase = 'scheduled_database';
    case ScheduledFull = 'scheduled_full';

    public function labelFa(): string
    {
        return match ($this) {
            self::Manual => 'دستی',
            self::OutboundReceipt => 'بعد از حواله خروج',
            self::ScheduledDatabase => 'زمان‌بندی — دیتابیس',
            self::ScheduledFull => 'زمان‌بندی — دیتابیس و فایل‌ها',
        };
    }

    public function includesProductFiles(): bool
    {
        return match ($this) {
            self::ScheduledDatabase => false,
            default => true,
        };
    }
}