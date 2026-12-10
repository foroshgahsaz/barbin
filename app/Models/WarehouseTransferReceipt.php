<?php

namespace App\Models;

use App\Enums\WarehouseReceiptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseTransferReceipt extends Model
{
    protected $fillable = [
        'receipt_number',
        'from_warehouse_id',
        'to_warehouse_id',
        'created_by',
        'status',
        'transferred_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => WarehouseReceiptStatus::class,
            'transferred_at' => 'datetime',
        ];
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(WarehouseTransferLine::class);
    }
}