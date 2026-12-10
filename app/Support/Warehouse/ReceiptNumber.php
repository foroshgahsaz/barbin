<?php

namespace App\Support\Warehouse;

final class ReceiptNumber
{
    public static function inbound(): string
    {
        return 'IN-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    }

    public static function outbound(): string
    {
        return 'OUT-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    }

    public static function transfer(): string
    {
        return 'XFR-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    }
}