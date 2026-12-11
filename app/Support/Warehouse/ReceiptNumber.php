<?php

namespace App\Support\Warehouse;

use Morilog\Jalali\Jalalian;

final class ReceiptNumber
{
    private static function dateSegment(): string
    {
        return Jalalian::fromDateTime(now())->format('ymd');
    }

    public static function inbound(): string
    {
        return 'IN-'.self::dateSegment().'-'.strtoupper(bin2hex(random_bytes(3)));
    }

    public static function outbound(): string
    {
        return 'OUT-'.self::dateSegment().'-'.strtoupper(bin2hex(random_bytes(3)));
    }

    public static function transfer(): string
    {
        return 'XFR-'.self::dateSegment().'-'.strtoupper(bin2hex(random_bytes(3)));
    }
}