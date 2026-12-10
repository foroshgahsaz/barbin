<?php

namespace App\Enums;

enum CartonEventType: string
{
    case Received = 'received';
    case Shipped = 'shipped';
    case Transferred = 'transferred';
    case WarrantyActivated = 'warranty_activated';
}