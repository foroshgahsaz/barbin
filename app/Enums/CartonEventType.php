<?php

namespace App\Enums;

enum CartonEventType: string
{
    case Received = 'received';
    case Shipped = 'shipped';
    case Transferred = 'transferred';
    case WarrantyActivated = 'warranty_activated';

    public function labelFa(): string
    {
        return match ($this) {
            self::Received => 'ورود انبار',
            self::Shipped => 'خروج / ارسال',
            self::Transferred => 'انتقال بین انبار',
            self::WarrantyActivated => 'فعال‌سازی گارانتی',
        };
    }
}