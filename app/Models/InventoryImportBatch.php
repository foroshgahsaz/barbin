<?php

namespace App\Models;

use App\Enums\FinanceImportPurpose;
use App\Enums\ImportBatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InventoryImportBatch extends Model
{
    protected $fillable = [
        'uploaded_by',
        'original_filename',
        'stored_path',
        'warehouse_purpose',
        'status',
        'row_count',
        'duplicate_codes_count',
        'invalid_rows_count',
        'zero_stock_count',
        'positive_stock_count',
        'preview_errors',
        'confirmed_at',
        'inventory_snapshot_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => ImportBatchStatus::class,
            'warehouse_purpose' => FinanceImportPurpose::class,
            'preview_errors' => 'array',
            'confirmed_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(InventorySnapshot::class, 'inventory_snapshot_id');
    }

    public function financeImport(): HasOne
    {
        return $this->hasOne(FinanceInventoryImport::class, 'inventory_import_batch_id');
    }
}