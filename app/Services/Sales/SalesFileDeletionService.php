<?php

namespace App\Services\Sales;

use App\Models\SalesFile;
use Illuminate\Support\Facades\DB;
use App\Support\StoragePaths;

class SalesFileDeletionService
{
    public function delete(SalesFile $salesFile): void
    {
        DB::transaction(function () use ($salesFile): void {
            $salesFile->loadMissing(['items']);

            $paths = array_filter([
                $salesFile->source_path,
                $salesFile->pdf_path,
                $salesFile->output_excel_path,
            ]);

            $salesFileId = $salesFile->id;

            $salesFile->items()->delete();
            $salesFile->pdfTokens()->delete();
            $salesFile->deliveryLogs()->delete();

            $salesFile->delete();

            foreach ($paths as $path) {
                StoragePaths::deleteIfExists($path);
            }

            StoragePaths::deleteIfExists('sales-pdfs/'.$salesFileId);
            StoragePaths::deleteIfExists('sales-exports/'.$salesFileId);
        });
    }
}