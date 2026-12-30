<?php

namespace App\Models;

use App\Enums\WarehouseReceiptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseOutboundReceipt extends Model
{
    protected $fillable = [
        'receipt_number',
        'warehouse_id',
        'created_by',
        'status',
        'shipped_at',
        'notes',
        'destination',
        'driver_name',
        'vehicle_plate',
        'lines_planned',
        'incomplete_outbound_approved_at',
        'incomplete_outbound_approved_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => WarehouseReceiptStatus::class,
            'shipped_at' => 'datetime',
            'lines_planned' => 'boolean',
            'incomplete_outbound_approved_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status?->isOpen() ?? false;
    }

    public function linesAreLocked(): bool
    {
        return ! $this->isOpen() || $this->cartonUnits()->exists();
    }

    public function allowsIncompleteOutbound(): bool
    {
        return $this->incomplete_outbound_approved_at !== null;
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(WarehouseOutboundLine::class);
    }

    public function cartonUnits(): HasMany
    {
        return $this->hasMany(CartonUnit::class);
    }
}
