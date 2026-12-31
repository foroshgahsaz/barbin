<?php

namespace Tests\Unit;

use App\Models\FinanceInventoryImport;
use App\Models\FinanceInventoryLine;
use App\Models\User;
use App\Services\Warehouse\FinanceInventoryImportDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceInventoryImportDeletionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletes_import_lines_and_record(): void
    {
        $user = User::factory()->create();
        $import = FinanceInventoryImport::query()->create([
            'uploaded_by' => $user->id,
            'original_filename' => 'test.xlsx',
            'stored_path' => 'finance-inventory-uploads/test.xlsx',
            'purpose' => 'opening',
            'skip_reconciliation' => true,
            'imported_at' => now(),
            'line_count' => 1,
        ]);
        FinanceInventoryLine::query()->create([
            'finance_inventory_import_id' => $import->id,
            'product_code' => 'A001',
            'quantity' => 5,
        ]);

        app(FinanceInventoryImportDeletionService::class)->delete($import);

        $this->assertDatabaseMissing('finance_inventory_imports', ['id' => $import->id]);
        $this->assertDatabaseCount('finance_inventory_lines', 0);
    }
}