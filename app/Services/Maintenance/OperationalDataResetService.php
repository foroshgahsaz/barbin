<?php

namespace App\Services\Maintenance;

use App\Models\ApplicationErrorLog;
use App\Models\AuditLog;
use App\Models\CartonContentInspection;
use App\Models\CartonContentInspectionLine;
use App\Models\CartonUnit;
use App\Models\CartonUnitEvent;
use App\Models\CatalogProduct;
use App\Models\CatalogProductCartonContent;
use App\Models\CatalogProductCartonContentLine;
use App\Models\CatalogProductPacking;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\DeliveryLog;
use App\Models\FinanceInventoryImport;
use App\Models\FinanceInventoryLine;
use App\Models\InventoryImportBatch;
use App\Models\InventorySnapshot;
use App\Models\InventorySnapshotItem;
use App\Models\PdfAccessToken;
use App\Models\SalesFile;
use App\Models\SalesFileItem;
use App\Models\WarehouseInboundLine;
use App\Models\WarehouseInboundReceipt;
use App\Models\WarehouseOutboundLine;
use App\Models\WarehouseOutboundReceipt;
use App\Models\WarehousePrintJob;
use App\Models\WarehouseTransferLine;
use App\Models\WarehouseTransferReceipt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class OperationalDataResetService
{
    /**
     * @return array<string, int> table or area label => row count affected
     */
    public function dryRunCounts(bool $dropCatalogWithoutImage = false): array
    {
        return $this->collectCounts($dropCatalogWithoutImage);
    }

    /**
     * @return array{counts: array<string, int>, catalog_kept: int, catalog_removed: int}
     */
    public function execute(bool $deleteGeneratedFiles = true, bool $dropCatalogWithoutImage = false): array
    {
        return DB::transaction(function () use ($deleteGeneratedFiles, $dropCatalogWithoutImage): array {
            $before = $this->collectCounts($dropCatalogWithoutImage);

            $this->deleteWarehouseOperations();
            $this->deleteFinanceAndInventory();
            $this->deleteSalesAndCustomers();
            $this->deleteAuxiliaryLogs();

            $removedCatalog = 0;
            if ($dropCatalogWithoutImage) {
                $removedCatalog = $this->pruneCatalogWithoutImages();
                $this->pruneProductMetadataForRemovedCatalog();
            }

            if ($deleteGeneratedFiles) {
                $this->deleteGeneratedStorage();
            }

            return [
                'counts' => $before,
                'catalog_kept' => CatalogProduct::query()->count(),
                'catalog_removed' => $removedCatalog,
            ];
        });
    }

    /**
     * @return array<string, int>
     */
    private function collectCounts(bool $dropCatalogWithoutImage): array
    {
        $counts = [];

        $counts['carton_unit_events'] = $this->countIfExists('carton_unit_events', CartonUnitEvent::class);
        $counts['carton_units'] = $this->countIfExists('carton_units', CartonUnit::class);
        $counts['warehouse_print_jobs'] = $this->countIfExists('warehouse_print_jobs', WarehousePrintJob::class);
        $counts['carton_content_inspection_lines'] = $this->countIfExists('carton_content_inspection_lines', CartonContentInspectionLine::class);
        $counts['carton_content_inspections'] = $this->countIfExists('carton_content_inspections', CartonContentInspection::class);
        $counts['warehouse_outbound_lines'] = $this->countIfExists('warehouse_outbound_lines', WarehouseOutboundLine::class);
        $counts['warehouse_outbound_receipts'] = $this->countIfExists('warehouse_outbound_receipts', WarehouseOutboundReceipt::class);
        $counts['warehouse_transfer_lines'] = $this->countIfExists('warehouse_transfer_lines', WarehouseTransferLine::class);
        $counts['warehouse_transfer_receipts'] = $this->countIfExists('warehouse_transfer_receipts', WarehouseTransferReceipt::class);
        $counts['warehouse_inbound_lines'] = $this->countIfExists('warehouse_inbound_lines', WarehouseInboundLine::class);
        $counts['warehouse_inbound_receipts'] = $this->countIfExists('warehouse_inbound_receipts', WarehouseInboundReceipt::class);
        $counts['finance_inventory_lines'] = $this->countIfExists('finance_inventory_lines', FinanceInventoryLine::class);
        $counts['finance_inventory_imports'] = $this->countIfExists('finance_inventory_imports', FinanceInventoryImport::class);
        $counts['inventory_snapshot_items'] = $this->countIfExists('inventory_snapshot_items', InventorySnapshotItem::class);
        $counts['inventory_snapshots'] = $this->countIfExists('inventory_snapshots', InventorySnapshot::class);
        $counts['inventory_import_batches'] = $this->countIfExists('inventory_import_batches', InventoryImportBatch::class);
        $counts['sales_file_items'] = $this->countIfExists('sales_file_items', SalesFileItem::class);
        $counts['sales_files'] = $this->countIfExists('sales_files', SalesFile::class);
        $counts['delivery_logs'] = $this->countIfExists('delivery_logs', DeliveryLog::class);
        $counts['pdf_access_tokens'] = $this->countIfExists('pdf_access_tokens', PdfAccessToken::class);
        $counts['audit_logs'] = $this->countIfExists('audit_logs', AuditLog::class);
        $counts['application_error_logs'] = $this->countIfExists('application_error_logs', ApplicationErrorLog::class);
        $counts['customers'] = $this->countIfExists('customers', Customer::class);
        $counts['customer_groups'] = $this->countIfExists('customer_groups', CustomerGroup::class);

        $counts['catalog_products_kept'] = CatalogProduct::query()->count();

        if ($dropCatalogWithoutImage) {
            $counts['catalog_products_without_image'] = CatalogProduct::query()->whereNull('product_image_id')->count();

            $keptCodes = CatalogProduct::query()->whereNotNull('product_image_id')->pluck('product_code');
            $counts['catalog_packings_extra'] = CatalogProductPacking::query()
                ->when($keptCodes->isNotEmpty(), fn ($q) => $q->whereNotIn('product_code', $keptCodes))
                ->when($keptCodes->isEmpty(), fn ($q) => $q)
                ->count();
            $counts['catalog_carton_content_extra'] = CatalogProductCartonContent::query()
                ->when($keptCodes->isNotEmpty(), fn ($q) => $q->whereNotIn('product_code', $keptCodes))
                ->when($keptCodes->isEmpty(), fn ($q) => $q)
                ->count();
        }

        return $counts;
    }

    private function deleteWarehouseOperations(): void
    {
        if (Schema::hasTable('carton_unit_events')) {
            CartonUnitEvent::query()->delete();
        }
        if (Schema::hasTable('carton_units')) {
            CartonUnit::query()->delete();
        }
        if (Schema::hasTable('warehouse_print_jobs')) {
            WarehousePrintJob::query()->delete();
        }
        if (Schema::hasTable('carton_content_inspection_lines')) {
            CartonContentInspectionLine::query()->delete();
        }
        if (Schema::hasTable('carton_content_inspections')) {
            CartonContentInspection::query()->delete();
        }
        if (Schema::hasTable('warehouse_outbound_lines')) {
            WarehouseOutboundLine::query()->delete();
        }
        if (Schema::hasTable('warehouse_outbound_receipts')) {
            WarehouseOutboundReceipt::query()->delete();
        }
        if (Schema::hasTable('warehouse_transfer_lines')) {
            WarehouseTransferLine::query()->delete();
        }
        if (Schema::hasTable('warehouse_transfer_receipts')) {
            WarehouseTransferReceipt::query()->delete();
        }
        if (Schema::hasTable('warehouse_inbound_lines')) {
            WarehouseInboundLine::query()->delete();
        }
        if (Schema::hasTable('warehouse_inbound_receipts')) {
            WarehouseInboundReceipt::query()->delete();
        }
    }

    private function deleteFinanceAndInventory(): void
    {
        if (Schema::hasTable('finance_inventory_lines')) {
            FinanceInventoryLine::query()->delete();
        }
        if (Schema::hasTable('finance_inventory_imports')) {
            FinanceInventoryImport::query()->delete();
        }
        if (Schema::hasTable('inventory_snapshot_items')) {
            InventorySnapshotItem::query()->delete();
        }
        if (Schema::hasTable('inventory_snapshots')) {
            InventorySnapshot::query()->delete();
        }
        if (Schema::hasTable('inventory_import_batches')) {
            InventoryImportBatch::query()->delete();
        }
    }

    private function deleteSalesAndCustomers(): void
    {
        if (Schema::hasTable('sales_file_items')) {
            SalesFileItem::query()->delete();
        }
        if (Schema::hasTable('sales_files')) {
            SalesFile::query()->delete();
        }
        if (Schema::hasTable('delivery_logs')) {
            DeliveryLog::query()->delete();
        }
        if (Schema::hasTable('customers')) {
            Customer::query()->delete();
        }
        if (Schema::hasTable('customer_groups')) {
            CustomerGroup::query()->delete();
        }
    }

    private function deleteAuxiliaryLogs(): void
    {
        if (Schema::hasTable('pdf_access_tokens')) {
            PdfAccessToken::query()->delete();
        }
        if (Schema::hasTable('audit_logs')) {
            AuditLog::query()->delete();
        }
        if (Schema::hasTable('application_error_logs')) {
            ApplicationErrorLog::query()->delete();
        }
    }

    private function pruneCatalogWithoutImages(): int
    {
        $count = CatalogProduct::query()->whereNull('product_image_id')->count();
        if ($count === 0) {
            return 0;
        }

        CatalogProduct::query()->whereNull('product_image_id')->delete();

        return $count;
    }

    private function pruneProductMetadataForRemovedCatalog(): void
    {
        $keptCodes = CatalogProduct::query()->whereNotNull('product_image_id')->pluck('product_code');

        if (Schema::hasTable('catalog_product_carton_content_lines')) {
            $staleContentIds = CatalogProductCartonContent::query()
                ->when($keptCodes->isNotEmpty(), fn ($q) => $q->whereNotIn('product_code', $keptCodes))
                ->when($keptCodes->isEmpty(), fn ($q) => $q)
                ->pluck('id');
            if ($staleContentIds->isNotEmpty()) {
                CatalogProductCartonContentLine::query()
                    ->whereIn('catalog_product_carton_content_id', $staleContentIds)
                    ->delete();
                CatalogProductCartonContent::query()->whereIn('id', $staleContentIds)->delete();
            }
        }

        if (Schema::hasTable('catalog_product_packings')) {
            CatalogProductPacking::query()
                ->when($keptCodes->isNotEmpty(), fn ($q) => $q->whereNotIn('product_code', $keptCodes))
                ->when($keptCodes->isEmpty(), fn ($q) => $q)
                ->delete();
        }
    }

    private function deleteGeneratedStorage(): void
    {
        foreach (['local', 'barbin'] as $diskName) {
            $disk = Storage::disk($diskName);
            foreach (['sales-pdfs', 'sales-outputs', 'inventory-uploads', 'warehouse-labels', 'finance-imports'] as $dir) {
                if ($disk->exists($dir)) {
                    $disk->deleteDirectory($dir);
                }
            }
        }
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     */
    private function countIfExists(string $table, string $modelClass): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        return $modelClass::query()->count();
    }
}