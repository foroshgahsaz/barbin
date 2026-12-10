<?php

namespace App\Models;

use App\Enums\FinanceImportPurpose;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceInventoryImport extends Model
{
    protected $fillable = [
        'uploaded_by',
        'original_filename',
        'stored_path',
        'purpose',
        'skip_reconciliation',
        'imported_at',
        'line_count',
        'inventory_import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'purpose' => FinanceImportPurpose::class,
            'skip_reconciliation' => 'boolean',
            'imported_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(FinanceInventoryLine::class);
    }

    public function inventoryBatch(): BelongsTo
    {
        return $this->belongsTo(InventoryImportBatch::class, 'inventory_import_batch_id');
    }
}