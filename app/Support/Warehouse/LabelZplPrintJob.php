<?php

namespace App\Support\Warehouse;

use App\Models\WarehousePrintJob;
use App\Support\WarehouseLabelStorage;

final class LabelZplPrintJob
{
    /**
     * @param  list<int>  $cartonUnitIds
     */
    public static function issue(string $zpl, array $cartonUnitIds, int $requestedByUserId): string
    {
        $token = bin2hex(random_bytes(16));
        $relative = 'warehouse-labels/zpl-'.$token.'.zpl';
        $storedPath = WarehouseLabelStorage::put($relative, $zpl);

        WarehousePrintJob::query()->create([
            'status' => 'pending',
            'file_path' => $storedPath,
            'requested_by' => $requestedByUserId,
            'meta' => [
                'public_token' => $token,
                'format' => 'zpl',
                'carton_unit_ids' => array_values(array_map('intval', $cartonUnitIds)),
            ],
        ]);

        return $token;
    }

    /**
     * @return array{zpl: string, carton_unit_ids: list<int>, user_id: int, job_id: int}|null
     */
    public static function pull(string $token): ?array
    {
        $job = WarehousePrintJob::query()
            ->where('status', 'pending')
            ->where('meta->public_token', $token)
            ->first();

        if ($job === null || $job->file_path === null) {
            return null;
        }

        $absolute = WarehouseLabelStorage::absolute($job->file_path);
        if ($absolute === null) {
            return null;
        }

        $zpl = @file_get_contents($absolute);
        if ($zpl === false || $zpl === '') {
            return null;
        }

        $unitIds = $job->meta['carton_unit_ids'] ?? [];
        if (! is_array($unitIds)) {
            $unitIds = [];
        }

        return [
            'zpl' => $zpl,
            'carton_unit_ids' => array_values(array_map('intval', $unitIds)),
            'user_id' => (int) $job->requested_by,
            'job_id' => (int) $job->id,
        ];
    }

    public static function forget(string $token): void
    {
        $job = WarehousePrintJob::query()
            ->where('status', 'pending')
            ->where('meta->public_token', $token)
            ->first();

        if ($job === null) {
            return;
        }

        $job->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }
}