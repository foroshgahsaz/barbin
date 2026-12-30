<?php

namespace App\Enums;

enum CartonEventType: string
{
    case Received = 'received';
    case Shipped = 'shipped';
    case Transferred = 'transferred';
    case WarrantyActivated = 'warranty_activated';
    case ContentInspected = 'content_inspected';
    case Relabeled = 'relabeled';
    case MarkedIncomplete = 'marked_incomplete';
    case LabelPrinted = 'label_printed';
    case OutboundReserved = 'outbound_reserved';

    public function labelFa(): string
    {
        return match ($this) {
            self::Received => 'ورود انبار',
            self::Shipped => 'خروج / ارسال',
            self::Transferred => 'انتقال بین انبار',
            self::WarrantyActivated => 'فعال‌سازی گارانتی',
            self::ContentInspected => 'کنترل محتوای کارتن',
            self::Relabeled => 'جایگزینی برچسب',
            self::MarkedIncomplete => 'ثبت ناقصی و انتقال به انبار ناقصی',
            self::LabelPrinted => 'چاپ برچسب',
            self::OutboundReserved => 'رزرو برای خروج',
        };
    }
}
