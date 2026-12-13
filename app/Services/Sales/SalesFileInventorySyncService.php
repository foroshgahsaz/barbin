<?php

namespace App\Services\Sales;

use App\Models\InventorySnapshot;
use App\Models\SalesFile;

class SalesFileInventorySyncService
{
    public function __construct(
        private readonly SalesInventoryMatcher $matcher,
    ) {}

    public function sync(SalesFile $salesFile): ?InventorySnapshot
    {
        $salesFile->loadMissing('items');
        $snapshot = InventorySnapshot::latestConfirmed();
        $codes = $salesFile->items->pluck('product_code');
        $stockMap = $snapshot !== null ? $snapshot->stockMapForCodes($codes) : [];

        foreach ($salesFile->items as $item) {
            $match = $this->matcher->match($item->product_code, $stockMap, $snapshot !== null);
            $item->update([
                'stock_quantity' => $match['quantity'],
                'stock_status' => $match['status'],
                'match_notes' => $match['notes'],
            ]);
        }

        if ($snapshot !== null) {
            $salesFile->update(['inventory_snapshot_id' => $snapshot->id]);
        }

        $salesFile->unsetRelation('items');

        return $snapshot;
    }
}