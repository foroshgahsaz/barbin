<?php

namespace App\Enums;

enum WarehousePackingType: string
{
    case Single = 'single';
    case TwoCarton = 'two_carton';
}