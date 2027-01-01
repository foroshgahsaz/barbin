<?php

namespace App\Services\Maintenance;

use App\Enums\SystemBackupStatus;
use App\Enums\SystemBackupTrigger;
use App\Jobs\CreateSystemBackupJob;
use App\Models\SystemBackup;
use App\Models\User;
use App\Models\WarehouseOutboundReceipt;
use App\Support\BarbinStorage;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class SystemBackupService
{
    public function queue(
        ?User $user,
        SystemBackupTrigger $trigger,
        ?WarehouseOutboundReceipt $outboundReceipt = null,
    ): ?SystemBackup {
        if (! config('barbin.backup.enabled', true)) {
            return null;
        }

        $retentionDays = (int) config('barbin.backup.retention_days', 7);

        $backup = SystemBackup::query()->create([
            'trigger' => $trigger,
            'status' => SystemBackupStatus::Pending,
            'created_by' => $user?->id,
            'warehouse_outbound_receipt_id' => $outboundReceipt?->id,
            'expires_at' => now()->addDays($retentionDays),
            'meta' => array_filter([
                'receipt_number' => $outboundReceipt?->receipt_number,
                'release' => config('barbin.release'),
            ]),
        ]);

        CreateSystemBackupJob::dispatch($backup->id);

        return $backup;
    }

    public function build(SystemBackup $backup): void
    {
        $backup->update(['status' => SystemBackupStatus::Processing]);

        $tempRoot = $this->makeTempDirectory();
        $zipLocalPath = null;

        try {
            $dumpName = $this->dumpDatabase($tempRoot);
            $this->writeManifest($tempRoot, $backup, $dumpName);

            $filename = $this->suggestFilename($backup);
            $relativeArchive = $this->archiveRelativePath($backup, $filename);
            $diskName = (string) config('barbin.backup.storage_disk', 'local');
            $disk = Storage::disk($diskName);
            $disk->makeDirectory(dirname($relativeArchive));

            $zipLocalPath = $tempRoot.'/archive.zip';
            $zip = new ZipArchive;
            if ($zip->open($zipLocalPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('ساخت فایل zip ممکن نشد.');
            }

            $zip->addFile($tempRoot.'/'.$dumpName, 'database/'.$dumpName);
            $zip->addFile($tempRoot.'/manifest.json', 'manifest.json');
            if ($backup->trigger->includesProductFiles()) {
                $this->addImageFilesToZip($zip);
            }
            $zip->close();

            if (! is_file($zipLocalPath)) {
                throw new RuntimeException('فایل پشتیبان ساخته نشد.');
            }

            $disk->put($relativeArchive, (string) file_get_contents($zipLocalPath));
            $size = $disk->size($relativeArchive);

            $backup->update([
                'status' => SystemBackupStatus::Completed,
                'archive_path' => $relativeArchive,
                'file_size_bytes' => $size,
                'original_filename' => $filename,
                'completed_at' => now(),
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            $backup->update([
                'status' => SystemBackupStatus::Failed,
                'error_message' => Str::limit($e->getMessage(), 2000),
            ]);

            throw $e;
        } finally {
            $this->deleteDirectory($tempRoot);
        }
    }

    public function deleteArchive(SystemBackup $backup): void
    {
        if (filled($backup->archive_path)) {
            $diskName = (string) config('barbin.backup.storage_disk', 'local');
            Storage::disk($diskName)->delete($backup->archive_path);
        }
    }

    public function pruneExpired(): int
    {
        $removed = 0;
        $query = SystemBackup::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now());

        /** @var SystemBackup $backup */
        foreach ($query->cursor() as $backup) {
            $this->deleteArchive($backup);
            $backup->delete();
            $removed++;
        }

        return $removed;
    }

    private function suggestFilename(SystemBackup $backup): string
    {
        $stamp = ($backup->created_at ?? now())->format('Ymd-His');
        $suffix = match ($backup->trigger) {
            SystemBackupTrigger::OutboundReceipt => 'out-'.($backup->meta['receipt_number'] ?? $backup->warehouse_outbound_receipt_id ?? 'export'),
            SystemBackupTrigger::Manual => 'manual-full',
            SystemBackupTrigger::ScheduledDatabase => 'db',
            SystemBackupTrigger::ScheduledFull => 'full',
        };

        return 'barbin-backup-'.$stamp.'-'.$suffix.'.zip';
    }

    private function archiveRelativePath(SystemBackup $backup, string $filename): string
    {
        $base = trim((string) config('barbin.backup.storage_directory', 'system-backups'), '/');
        $folder = ($backup->created_at ?? now())->format('Y/m');

        return $base.'/'.$folder.'/'.$backup->id.'-'.$filename;
    }

    private function makeTempDirectory(): string
    {
        $path = sys_get_temp_dir().'/barbin-backup-'.Str::random(16);
        if (! is_dir($path) && ! mkdir($path, 0700, true) && ! is_dir($path)) {
            throw new RuntimeException('پوشه موقت ساخته نشد.');
        }

        return $path;
    }

    private function deleteDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $items = scandir($path);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = $path.'/'.$item;
            if (is_dir($full)) {
                $this->deleteDirectory($full);
            } else {
                @unlink($full);
            }
        }

        @rmdir($path);
    }

    private function dumpDatabase(string $tempRoot): string
    {
        $connection = (string) config('database.default');
        $config = config('database.connections.'.$connection);

        if (! is_array($config)) {
            throw new RuntimeException('تنظیمات دیتابیس یافت نشد.');
        }

        return match ($config['driver'] ?? '') {
            'sqlite' => $this->dumpSqlite($config, $tempRoot),
            'mysql' => $this->dumpMysql($config, $tempRoot),
            default => throw new RuntimeException('پشتیبان‌گیری از این نوع دیتابیس پشتیبانی نمی‌شود.'),
        };
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function dumpSqlite(array $config, string $tempRoot): string
    {
        $database = (string) ($config['database'] ?? '');
        if ($database === ':memory:') {
            throw new RuntimeException('پشتیبان از دیتابیس in-memory پشتیبانی نمی‌شود.');
        }

        if (! is_file($database)) {
            throw new RuntimeException('فایل دیتابیس یافت نشد: '.$database);
        }

        $target = $tempRoot.'/database.sqlite';
        if (! copy($database, $target)) {
            throw new RuntimeException('کپی فایل sqlite ناموفق بود.');
        }

        return 'database.sqlite';
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function dumpMysql(array $config, string $tempRoot): string
    {
        $target = $tempRoot.'/database.sql';
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($database === '' || $username === '') {
            throw new RuntimeException('نام دیتابیس یا کاربر MySQL خالی است.');
        }

        $binary = $this->resolveMysqldumpBinary();

        $command = [
            $binary,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            $database,
        ];

        $result = Process::timeout(900)
            ->env(array_filter(['MYSQL_PWD' => $password !== '' ? $password : null]))
            ->run($command);

        if (! $result->successful()) {
            throw new RuntimeException('mysqldump ناموفق: '.$result->errorOutput());
        }

        file_put_contents($target, $result->output());

        return 'database.sql';
    }

    private function resolveMysqldumpBinary(): string
    {
        $configured = trim((string) config('barbin.backup.mysqldump_binary', ''));
        if ($configured !== '') {
            return $configured;
        }

        foreach (['mysqldump', 'mariadb-dump'] as $candidate) {
            $result = Process::timeout(5)->run(['which', $candidate]);
            if ($result->successful()) {
                $path = trim($result->output());
                if ($path !== '') {
                    return $path;
                }
            }
        }

        return 'mysqldump';
    }

    public function queueScheduled(SystemBackupTrigger $trigger): ?SystemBackup
    {
        if (! in_array($trigger, [SystemBackupTrigger::ScheduledDatabase, SystemBackupTrigger::ScheduledFull], true)) {
            throw new \InvalidArgumentException('تریگر زمان‌بندی نامعتبر است.');
        }

        return $this->queue(null, $trigger);
    }

    private function writeManifest(string $tempRoot, SystemBackup $backup, string $dumpName): void
    {
        $manifest = [
            'app' => config('app.name'),
            'release' => config('barbin.release'),
            'created_at' => now()->toIso8601String(),
            'backup_id' => $backup->id,
            'trigger' => $backup->trigger->value,
            'database_file' => $dumpName,
            'includes_product_files' => $backup->trigger->includesProductFiles(),
            'outbound_receipt_id' => $backup->warehouse_outbound_receipt_id,
            'receipt_number' => $backup->meta['receipt_number'] ?? null,
        ];

        file_put_contents(
            $tempRoot.'/manifest.json',
            (string) json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        );
    }

    private function addImageFilesToZip(ZipArchive $zip): void
    {
        /** @var list<string> $directories */
        $directories = config('barbin.backup.file_directories', ['product-images', 'product-images-uploads']);
        /** @var list<string> $disks */
        $disks = array_values(array_unique([
            BarbinStorage::diskName(),
            'local',
            'barbin',
        ]));

        $added = [];

        foreach ($directories as $directory) {
            $directory = trim(str_replace('\\', '/', $directory), '/');
            if ($directory === '') {
                continue;
            }

            foreach ($disks as $diskName) {
                try {
                    $disk = Storage::disk($diskName);
                } catch (\Throwable) {
                    continue;
                }

                if (! $disk->exists($directory)) {
                    continue;
                }

                foreach ($disk->allFiles($directory) as $relative) {
                    $key = 'files/'.$relative;
                    if (isset($added[$key])) {
                        continue;
                    }

                    $absolute = $disk->path($relative);
                    if (! is_file($absolute)) {
                        continue;
                    }

                    $zip->addFile($absolute, $key);
                    $added[$key] = true;
                }
            }
        }
    }
}