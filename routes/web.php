<?php

use App\Http\Controllers\SecurePdfController;
use App\Http\Controllers\SystemBackupDownloadController;
use App\Http\Controllers\WarehouseLabelPdfController;
use App\Http\Controllers\WarehouseLabelZplJobController;
use App\Http\Controllers\WarehouseLabelZplSampleController;
use App\Http\Controllers\WarehouseOutboundReceiptPdfController;
use App\Support\DeployProbe;
use App\Support\MediaPath;
use Illuminate\Support\Facades\Route;

Route::get('/deploy-status', function () {
    return response()->json(DeployProbe::report());
});

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/pdf/{token}', [SecurePdfController::class, 'show'])->name('pdf.secure');

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/warehouse/labels/{token}', WarehouseLabelPdfController::class)->name('warehouse.labels.pdf');
    Route::get('/warehouse/outbound/{receipt}/pdf', WarehouseOutboundReceiptPdfController::class)->name('warehouse.outbound.pdf');
    Route::get('/warehouse/labels/zpl/sample', WarehouseLabelZplSampleController::class)
        ->name('warehouse.labels.zpl.sample');
    Route::get('/warehouse/labels/zpl/job/{token}', [WarehouseLabelZplJobController::class, 'show'])
        ->name('warehouse.labels.zpl.job');
    Route::post('/warehouse/labels/zpl/job/{token}/printed', [WarehouseLabelZplJobController::class, 'markPrinted'])
        ->name('warehouse.labels.zpl.job.printed');
    Route::get('/admin/system-backups/{backup}/download', SystemBackupDownloadController::class)
        ->name('system-backups.download');
});

Route::get('/storage/{path}', function (string $path) {
    $path = ltrim(str_replace('\\', '/', $path), '/');
    if (str_contains($path, '..')) {
        abort(404);
    }
    if (! MediaPath::exists($path)) {
        abort(404);
    }
    $absolute = MediaPath::absolute($path);
    if ($absolute === null || ! is_file($absolute)) {
        abort(404);
    }

    $mime = mime_content_type($absolute) ?: 'application/octet-stream';

    return response()->file($absolute, [
        'Cache-Control' => 'public, max-age=86400',
        'Content-Type' => $mime,
    ]);
})->where('path', '.*')->name('storage.fallback');
