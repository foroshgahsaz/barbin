<?php

namespace App\Support\Warehouse;

use App\Models\WarehouseOutboundReceipt;

final class OutboundDestinationOptions
{
    /**
     * @return array<string, string>
     */
    public static function search(?string $search, int $limit = 50): array
    {
        $search = trim((string) $search);

        $query = WarehouseOutboundReceipt::query()
            ->whereNotNull('destination')
            ->where('destination', '!=', '');

        if ($search !== '') {
            $query->where('destination', 'like', '%'.$search.'%');
        }

        return $query
            ->select('destination')
            ->distinct()
            ->orderBy('destination')
            ->limit($limit)
            ->pluck('destination', 'destination')
            ->all();
    }

    public static function normalize(?string $destination): ?string
    {
        $value = trim((string) $destination);

        return $value === '' ? null : mb_substr($value, 0, 255);
    }
}
