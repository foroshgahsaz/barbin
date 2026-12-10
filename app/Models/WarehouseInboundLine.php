<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseInboundLine extends Model
{
    protected $fillable = [
        'warehouse_inbound_receipt_id',
        'product_code',
        'description',
        'quantity',
        'labels_small_printed',
        'labels_large_printed',
        'labels_single_printed',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(WarehouseInboundReceipt::class, 'warehouse_inbound_receipt_id');
    }

    public function cartonUnits(): HasMany
    {
        return $this->hasMany(CartonUnit::class);
    }
}