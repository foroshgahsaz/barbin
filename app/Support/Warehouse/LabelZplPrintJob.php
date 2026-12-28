<?php

namespace App\Support\Warehouse;

use Illuminate\Support\Facades\Cache;

final class LabelZplPrintJob
{
    /**
     * @param  list<int>  $cartonUnitIds
     */
    public static function issue(string $zpl, array $cartonUnitIds, int $requestedByUserId): string
    {
        $token = bin2hex(random_bytes(16));
        Cache::put(self::cacheKey($token), [
            'zpl' => $zpl,
            'carton_unit_ids' => array_values(array_map('intval', $cartonUnitIds)),
            'user_id' => $requestedByUserId,
        ], now()->addHours(2));

        return $token;
    }

    /**
     * @return array{zpl: string, carton_unit_ids: list<int>, user_id: int}|null
     */
    public static function pull(string $token): ?array
    {
        $payload = Cache::get(self::cacheKey($token));
        if (! is_array($payload) || ! isset($payload['zpl'], $payload['carton_unit_ids'], $payload['user_id'])) {
            return null;
        }

        /** @var array{zpl: string, carton_unit_ids: list<int>, user_id: int} $payload */
        return $payload;
    }

    public static function forget(string $token): void
    {
        Cache::forget(self::cacheKey($token));
    }

    private static function cacheKey(string $token): string
    {
        return 'warehouse_label_zpl:'.$token;
    }
}