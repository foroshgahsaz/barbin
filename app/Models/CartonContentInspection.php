<?php

namespace App\Models;

use App\Enums\CartonContentInspectionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CartonContentInspection extends Model
{
    protected $fillable = [
        'carton_unit_id',
        'replacement_carton_unit_id',
        'user_id',
        'inspection_type',
        'result',
        'notes',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'inspection_type' => CartonContentInspectionType::class,
            'occurred_at' => 'datetime',
        ];
    }

    public function cartonUnit(): BelongsTo
    {
        return $this->belongsTo(CartonUnit::class);
    }

    public function replacementCartonUnit(): BelongsTo
    {
        return $this->belongsTo(CartonUnit::class, 'replacement_carton_unit_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CartonContentInspectionLine::class);
    }
}