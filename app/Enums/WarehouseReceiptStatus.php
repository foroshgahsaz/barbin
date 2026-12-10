<?php

namespace App\Enums;

enum WarehouseReceiptStatus: string
{
    case Draft = 'draft';
    case Labeling = 'labeling';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}