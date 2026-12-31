<?php

namespace App\Enums;

enum SystemBackupStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    public function labelFa(): string
    {
        return match ($this) {
            self::Pending => 'در صف',
            self::Processing => 'در حال ساخت',
            self::Completed => 'آماده',
            self::Failed => 'خطا',
        };
    }
}