<?php

namespace App\Services\Inventory;

use App\Models\InventoryImportBatch;
use App\Models\InventorySnapshot;
use App\Models\SalesFile;
use Illuminate\Support\Facades\DB;

class InventorySnapshotDeletionService
{
    public function delete(InventorySnapshot $snapshot): void
    {
        DB::transaction(function () use ($snapshot): void {
            $snapshot->items()->delete();

            SalesFile::query()
                ->where('inventory_snapshot_id', $snapshot->id)
                ->update(['inventory_snapshot_id' => null]);

            InventoryImportBatch::query()
                ->where('inventory_snapshot_id', $snapshot->id)
                ->update(['inventory_snapshot_id' => null]);

            $snapshot->delete();
        });
    }
}