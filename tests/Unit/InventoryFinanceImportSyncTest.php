<?php

namespace Tests\Unit;

use App\Enums\FinanceImportPurpose;
use App\Enums\ImportBatchStatus;
use App\Models\FinanceInventoryImport;
use App\Models\InventoryImportBatch;
use App\Models\User;
use App\Services\Inventory\InventoryImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryFinanceImportSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_creates_linked_finance_import(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $path = 'inventory-uploads/test-demo.csv';
        Storage::disk('local')->put($path, "کد کالا\tشرح\tمانده\n901100\tتست\t5\n");

        $batch = app(InventoryImportService::class)->createPreview(
            $user,
            'test-demo.csv',
            $path,
            FinanceImportPurpose::Opening,
        );

        app(InventoryImportService::class)->confirm($batch->fresh(), false);

        $batch->refresh();
        $this->assertSame(ImportBatchStatus::Confirmed, $batch->status);
        $this->assertNotNull($batch->financeImport);
        $this->assertSame($batch->id, $batch->financeImport->inventory_import_batch_id);
        $this->assertSame(1, FinanceInventoryImport::query()->count());
        $this->assertSame('901100', $batch->financeImport->lines()->first()?->product_code);
    }
}