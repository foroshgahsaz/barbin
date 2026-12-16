<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartonContentInspectionLine extends Model
{
    protected $fillable = [
        'carton_content_inspection_id',
        'component_name',
        'expected_quantity',
        'actual_quantity',
        'removed_quantity',
    ];

    protected function casts(): array
    {
        return [
            'expected_quantity' => 'integer',
            'actual_quantity' => 'integer',
            'removed_quantity' => 'integer',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(CartonContentInspection::class, 'carton_content_inspection_id');
    }
}