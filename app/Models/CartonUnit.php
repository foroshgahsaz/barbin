<?php

namespace App\Models;

use App\Enums\CartonContentStatus;
use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CartonUnit extends Model
{
    protected $fillable = [
        'serial',
        'product_code',
        'half_role',
        'warehouse_id',
        'status',
        'content_status',
        'finance_inventory_import_id',
        'warehouse_inbound_receipt_id',
        'warehouse_inbound_line_id',
        'warehouse_outbound_receipt_id',
        'superseded_by_carton_unit_id',
        'received_at',
        'label_printed_at',
        'shipped_at',
        'warranty_code',
        'warranty_customer_mobile',
        'warranty_activated_at',
    ];

    protected function casts(): array
    {
        return [
            'half_role' => CartonHalfRole::class,
            'status' => CartonUnitStatus::class,
            'content_status' => CartonContentStatus::class,
            'received_at' => 'datetime',
            'label_printed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'warranty_activated_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(CartonUnitEvent::class)->orderByDesc('occurred_at');
    }

    public function inboundReceipt(): BelongsTo
    {
        return $this->belongsTo(WarehouseInboundReceipt::class, 'warehouse_inbound_receipt_id');
    }

    public function outboundReceipt(): BelongsTo
    {
        return $this->belongsTo(WarehouseOutboundReceipt::class, 'warehouse_outbound_receipt_id');
    }

    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by_carton_unit_id');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(CartonContentInspection::class)->orderByDesc('occurred_at');
    }
}