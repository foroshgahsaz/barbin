<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseOutboundLine extends Model
{
    protected $fillable = [
        'warehouse_outbound_receipt_id',
        'product_code',
        'description',
        'quantity_expected',
        'quantity_scanned',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(WarehouseOutboundReceipt::class, 'warehouse_outbound_receipt_id');
    }
}