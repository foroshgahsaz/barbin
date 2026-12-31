<?php

namespace Tests\Feature;

use App\Enums\SystemBackupStatus;
use App\Enums\SystemBackupTrigger;
use App\Jobs\CreateSystemBackupJob;
use App\Models\SystemBackup;
use App\Models\User;
use App\Services\Maintenance\SystemBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_queue_creates_record_and_dispatches_job(): void
    {
        config(['barbin.backup.enabled' => true]);
        Queue::fake();

        $user = User::factory()->create();
        $backup = app(SystemBackupService::class)->queue($user, SystemBackupTrigger::Manual);

        $this->assertNotNull($backup);
        $this->assertDatabaseHas('system_backups', [
            'id' => $backup->id,
            'trigger' => SystemBackupTrigger::Manual->value,
            'status' => SystemBackupStatus::Pending->value,
        ]);
        Queue::assertPushed(CreateSystemBackupJob::class, fn (CreateSystemBackupJob $job) => $job->systemBackupId === $backup->id);
    }

    public function test_prune_expired_removes_record_and_file(): void
    {
        Storage::fake('local');
        config([
            'barbin.backup.storage_disk' => 'local',
        ]);

        $path = 'system-backups/2026/01/demo.zip';
        Storage::disk('local')->put($path, 'zip-bytes');

        $backup = SystemBackup::query()->create([
            'trigger' => SystemBackupTrigger::Manual,
            'status' => SystemBackupStatus::Completed,
            'archive_path' => $path,
            'file_size_bytes' => 8,
            'expires_at' => now()->subDay(),
        ]);

        $removed = app(SystemBackupService::class)->pruneExpired();

        $this->assertSame(1, $removed);
        $this->assertDatabaseMissing('system_backups', ['id' => $backup->id]);
        Storage::disk('local')->assertMissing($path);
    }
}