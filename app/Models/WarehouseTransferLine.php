<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseTransferLine extends Model
{
    protected $fillable = [
        'warehouse_transfer_receipt_id',
        'product_code',
        'description',
        'quantity_expected',
        'quantity_scanned',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(WarehouseTransferReceipt::class, 'warehouse_transfer_receipt_id');
    }
}