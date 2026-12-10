<?php

namespace App\Services\Warehouse;

use App\Enums\FinanceImportPurpose;
use App\Models\FinanceInventoryImport;
use App\Models\FinanceInventoryLine;
use App\Models\User;
use App\Services\Excel\ColumnResolver;
use App\Services\Excel\SpreadsheetReader;
use App\Support\NumericCell;
use App\Support\ProductCode;
use App\Support\Warehouse\MotherCartonFilter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FinanceInventoryImportService
{
    /**
     * @return array{import: FinanceInventoryImport, lines: list<array{product_code: string, description: ?string, quantity: float}>, skipped: list<string>}
     */
    public function importFromStoredPath(
        User $user,
        string $originalFilename,
        string $storedPath,
        FinanceImportPurpose $purpose,
        bool $skipReconciliation,
    ): array {
        $absolute = Storage::disk('local')->path($storedPath);
        $rows = SpreadsheetReader::rows($absolute);

        if ($rows === []) {
            throw new \InvalidArgumentException('فایل خالی است.');
        }

        $header = array_map(fn ($c) => (string) $c, $rows[0]);
        $config = config('barbin.inventory');
        $codeIdx = ColumnResolver::resolveIndex($header, $config['code_headers']);
        $descIdx = ColumnResolver::resolveIndex($header, $config['description_headers']);
        $qtyIdx = ColumnResolver::resolveIndex($header, $config['quantity_headers']);

        if ($codeIdx === null || $qtyIdx === null) {
            throw new \InvalidArgumentException('ستون کد کالا یا مانده یافت نشد.');
        }

        $parsed = [];
        $skipped = [];

        foreach (array_slice($rows, 1) as $row) {
            $code = ProductCode::normalize($row[$codeIdx] ?? null);
            if ($code === null) {
                continue;
            }

            $description = $descIdx !== null ? trim((string) ($row[$descIdx] ?? '')) : null;
            if (MotherCartonFilter::isPackagingOnly($code, $description)) {
                $skipped[] = $code;

                continue;
            }

            $quantity = NumericCell::toFloat($row[$qtyIdx] ?? 0) ?? 0.0;
            if ($quantity <= 0) {
                continue;
            }

            $parsed[] = [
                'product_code' => $code,
                'description' => $description !== '' ? $description : null,
                'quantity' => $quantity,
            ];
        }

        return DB::transaction(function () use ($user, $originalFilename, $storedPath, $purpose, $skipReconciliation, $parsed, $skipped) {
            $import = FinanceInventoryImport::query()->create([
                'uploaded_by' => $user->id,
                'original_filename' => $originalFilename,
                'stored_path' => $storedPath,
                'purpose' => $purpose,
                'skip_reconciliation' => $skipReconciliation,
                'imported_at' => now(),
                'line_count' => count($parsed),
            ]);

            foreach ($parsed as $line) {
                FinanceInventoryLine::query()->create([
                    'finance_inventory_import_id' => $import->id,
                    'product_code' => $line['product_code'],
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                ]);
            }

            return ['import' => $import, 'lines' => $parsed, 'skipped' => $skipped];
        });
    }
}