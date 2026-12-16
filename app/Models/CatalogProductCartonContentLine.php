<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogProductCartonContentLine extends Model
{
    protected $fillable = [
        'catalog_product_carton_content_id',
        'component_name',
        'quantity',
        'scan_code',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(CatalogProductCartonContent::class, 'catalog_product_carton_content_id');
    }
}