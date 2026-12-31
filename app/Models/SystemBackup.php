<?php

namespace App\Models;

use App\Enums\SystemBackupStatus;
use App\Enums\SystemBackupTrigger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemBackup extends Model
{
    protected $fillable = [
        'trigger',
        'status',
        'created_by',
        'warehouse_outbound_receipt_id',
        'archive_path',
        'file_size_bytes',
        'original_filename',
        'error_message',
        'meta',
        'completed_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'trigger' => SystemBackupTrigger::class,
            'status' => SystemBackupStatus::class,
            'meta' => 'array',
            'completed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function outboundReceipt(): BelongsTo
    {
        return $this->belongsTo(WarehouseOutboundReceipt::class, 'warehouse_outbound_receipt_id');
    }

    public function downloadFilename(): string
    {
        if (filled($this->original_filename)) {
            return $this->original_filename;
        }

        return 'barbin-backup-'.$this->id.'.zip';
    }

    public function isDownloadable(): bool
    {
        return $this->status === SystemBackupStatus::Completed
            && filled($this->archive_path);
    }
}