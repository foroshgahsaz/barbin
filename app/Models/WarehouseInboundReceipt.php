<?php

namespace App\Models;

use App\Enums\WarehouseReceiptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseInboundReceipt extends Model
{
    protected $fillable = [
        'receipt_number',
        'warehouse_id',
        'created_by',
        'finance_inventory_import_id',
        'status',
        'received_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => WarehouseReceiptStatus::class,
            'received_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function financeImport(): BelongsTo
    {
        return $this->belongsTo(FinanceInventoryImport::class, 'finance_inventory_import_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(WarehouseInboundLine::class);
    }

    public function cartonUnits(): HasMany
    {
        return $this->hasMany(CartonUnit::class);
    }
}