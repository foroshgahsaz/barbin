<?php

namespace App\Http\Controllers;

use App\Models\SystemBackup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemBackupDownloadController extends Controller
{
    public function __invoke(Request $request, SystemBackup $backup): StreamedResponse
    {
        abort_unless($request->user()?->can('settings.manage') ?? false, 403);

        if (! $backup->isDownloadable()) {
            abort(404);
        }

        $diskName = (string) config('barbin.backup.storage_disk', 'local');
        $disk = Storage::disk($diskName);
        $path = (string) $backup->archive_path;

        if (! $disk->exists($path)) {
            abort(404);
        }

        return $disk->download($path, $backup->downloadFilename());
    }
}