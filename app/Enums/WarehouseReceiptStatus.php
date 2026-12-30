<?php

namespace App\Enums;

enum WarehouseReceiptStatus: string
{
    case Draft = 'draft';
    case Labeling = 'labeling';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function labelFa(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس',
            self::Labeling => 'در حال اسکن',
            self::Completed => 'صادر شده',
            self::Cancelled => 'باطل',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Draft || $this === self::Labeling;
    }
}
