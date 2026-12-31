<?php

namespace App\Jobs;

use App\Models\SystemBackup;
use App\Services\Maintenance\SystemBackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CreateSystemBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1200;

    public function __construct(
        public int $systemBackupId,
    ) {}

    public function handle(SystemBackupService $backups): void
    {
        $backup = SystemBackup::query()->find($this->systemBackupId);
        if ($backup === null) {
            return;
        }

        if ($backup->status?->value === 'completed') {
            return;
        }

        try {
            $backups->build($backup);
        } finally {
            $backups->pruneExpired();
        }
    }
}