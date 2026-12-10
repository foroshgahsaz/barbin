<?php

namespace App\Models;

use App\Enums\CartonEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartonUnitEvent extends Model
{
    protected $fillable = [
        'carton_unit_id',
        'event_type',
        'warehouse_id',
        'user_id',
        'warehouse_inbound_receipt_id',
        'warehouse_outbound_receipt_id',
        'warehouse_transfer_receipt_id',
        'meta',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => CartonEventType::class,
            'meta' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function cartonUnit(): BelongsTo
    {
        return $this->belongsTo(CartonUnit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}