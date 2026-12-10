<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceInventoryLine extends Model
{
    protected $fillable = [
        'finance_inventory_import_id',
        'product_code',
        'description',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(FinanceInventoryImport::class, 'finance_inventory_import_id');
    }
}