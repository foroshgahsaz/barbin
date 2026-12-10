<?php

namespace App\Models;

use App\Enums\WarehousePackingType;
use Illuminate\Database\Eloquent\Model;

class CatalogProductPacking extends Model
{
    protected $fillable = [
        'product_code',
        'packing_type',
        'small_pieces',
        'large_pieces',
        'confirmed',
    ];

    protected function casts(): array
    {
        return [
            'packing_type' => WarehousePackingType::class,
            'confirmed' => 'boolean',
        ];
    }
}