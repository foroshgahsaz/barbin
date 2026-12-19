<?php

namespace App\Services\Inventory;

use App\Models\FinanceInventoryImport;
use App\Models\InventoryImportBatch;
use Illuminate\Support\Facades\DB;
use App\Support\StoragePaths;

class InventoryImportBatchDeletionService
{
    public function __construct(
        private readonly InventorySnapshotDeletionService $snapshotDeletion,
    ) {}

    public function delete(InventoryImportBatch $batch, bool $deleteLinkedSnapshot = false): void
    {
        DB::transaction(function () use ($batch, $deleteLinkedSnapshot): void {
            $batch->refresh();

            $snapshot = $batch->snapshot;
            $storedPath = $batch->stored_path;

            FinanceInventoryImport::query()
                ->where('inventory_import_batch_id', $batch->id)
                ->delete();

            if ($deleteLinkedSnapshot && $snapshot !== null) {
                $this->snapshotDeletion->delete($snapshot);
            } else {
                $batch->update(['inventory_snapshot_id' => null]);
            }

            $batch->delete();

            StoragePaths::deleteIfExists($storedPath);
        });
    }
}