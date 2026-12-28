<?php

namespace App\Support\Warehouse;

use App\Models\WarehousePrintJob;
use App\Support\WarehouseLabelStorage;

final class LabelZplPrintJob
{
    private const INLINE_PAYLOAD_MAX_BYTES = 1_500_000;

    /**
     * @param  list<int>  $cartonUnitIds
     * @return array{token: string, count: int, delivery: 'inline'|'fetch', inline_zpl: ?string}
     */
    public static function issue(string $zpl, array $cartonUnitIds, int $requestedByUserId): array
    {
        $token = bin2hex(random_bytes(16));
        $unitIds = array_values(array_map('intval', $cartonUnitIds));
        $storedPath = null;

        try {
            $relative = 'warehouse-labels/zpl-'.$token.'.zpl';
            $storedPath = WarehouseLabelStorage::put($relative, $zpl);
        } catch (\Throwable) {
            $storedPath = null;
        }

        WarehousePrintJob::query()->create([
            'public_token' => $token,
            'status' => 'pending',
            'file_path' => $storedPath,
            'payload' => $zpl,
            'requested_by' => $requestedByUserId,
            'meta' => [
                'public_token' => $token,
                'format' => 'zpl',
                'carton_unit_ids' => $unitIds,
            ],
        ]);

        $inline = strlen($zpl) <= self::INLINE_PAYLOAD_MAX_BYTES;

        return [
            'token' => $token,
            'count' => count($unitIds),
            'delivery' => $inline ? 'inline' : 'fetch',
            'inline_zpl' => $inline ? $zpl : null,
        ];
    }

    /**
     * @return array{zpl: string, carton_unit_ids: list<int>, user_id: int, job_id: int}|null
     */
    public static function pull(string $token): ?array
    {
        $job = self::findPending($token);
        if ($job === null) {
            return null;
        }

        return self::materialize($job);
    }

    /**
     * برای ثبت «چاپ شده» حتی اگر job قبلاً complete شده (چاپ موفق + ثبت ناموفق).
     *
     * @return array{zpl: string, carton_unit_ids: list<int>, user_id: int, job_id: int}|null
     */
    public static function resolveForMarking(string $token, int $userId): ?array
    {
        $job = self::findByToken($token);
        if ($job === null || (int) $job->requested_by !== $userId) {
            return null;
        }

        return self::materialize($job);
    }

    /**
     * @return array{zpl: string, carton_unit_ids: list<int>, user_id: int, job_id: int}|null
     */
    private static function materialize(WarehousePrintJob $job): ?array
    {

        $zpl = $job->payload;
        if (! is_string($zpl) || $zpl === '') {
            $zpl = self::readZplFromFile($job->file_path);
        }

        if ($zpl === null || $zpl === '') {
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
        $job = self::findByToken($token);
        if ($job === null || $job->status !== 'pending') {
            return;
        }

        $job->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    private static function findPending(string $token): ?WarehousePrintJob
    {
        return WarehousePrintJob::query()
            ->where('status', 'pending')
            ->where(function ($query) use ($token): void {
                $query->where('public_token', $token)
                    ->orWhere('meta->public_token', $token);
            })
            ->first();
    }

    private static function findByToken(string $token): ?WarehousePrintJob
    {
        return WarehousePrintJob::query()
            ->where(function ($query) use ($token): void {
                $query->where('public_token', $token)
                    ->orWhere('meta->public_token', $token);
            })
            ->orderByDesc('id')
            ->first();
    }

    private static function readZplFromFile(?string $filePath): ?string
    {
        if ($filePath === null) {
            return null;
        }

        $absolute = WarehouseLabelStorage::absolute($filePath);
        if ($absolute === null) {
            return null;
        }

        $zpl = @file_get_contents($absolute);

        return $zpl === false ? null : $zpl;
    }
}