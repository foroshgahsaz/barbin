<?php

namespace App\Services\Warehouse;

use App\Models\FinanceInventoryImport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FinanceInventoryImportDeletionService
{
    public function delete(FinanceInventoryImport $import): void
    {
        DB::transaction(function () use ($import): void {
            if (filled($import->stored_path)) {
                Storage::disk('local')->delete($import->stored_path);
            }

            $import->lines()->delete();
            $import->delete();
        });
    }
}