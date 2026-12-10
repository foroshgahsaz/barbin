<?php

namespace Database\Seeders;

use App\Enums\CartonEventType;
use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\FinanceImportPurpose;
use App\Enums\WarehousePackingType;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\CartonUnitEvent;
use App\Models\CatalogProduct;
use App\Models\CatalogProductPacking;
use App\Models\FinanceInventoryImport;
use App\Models\FinanceInventoryLine;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseInboundLine;
use App\Models\WarehouseInboundReceipt;
use App\Models\WarehouseOutboundLine;
use App\Models\WarehouseOutboundReceipt;
use App\Models\WarehouseTransferLine;
use App\Models\WarehouseTransferReceipt;
use App\Services\Warehouse\CartonLabelPdfGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WarehouseDemonstrationSeeder extends Seeder
{
    public const DEMO_MARKER = 'warehouse-demo-v1';

    private int $twoCartonPairCounter = 0;

    /** @var list<string> */
    public static array $sampleSerials = [
        'BRB-VR-DEMO0001-S',
        'BRB-VR-DEMO0001-L',
        'BRB-CN-DEMO0001-S',
        'BRB-VR-DEMO0501-N',
        'BRB-VR-DEMO0502-N',
    ];

    public function run(): void
    {
        $this->call(WarehouseSeeder::class);

        $user = User::query()->first();
        if ($user === null) {
            $this->command?->error('کاربری در دیتابیس نیست — ابتدا کاربر ادمین بسازید.');

            return;
        }

        if (FinanceInventoryImport::query()->where('stored_path', 'like', '%'.self::DEMO_MARKER.'%')->exists()) {
            $this->command?->warn('دمو انبار قبلاً seed شده. برای بازنشانی: php artisan barbin:warehouse-demo-seed --fresh');

            return;
        }

        $varamin = Warehouse::query()->where('code', 'VR')->firstOrFail();
        $chini = Warehouse::query()->where('code', 'CN')->firstOrFail();
        $receivedAt = now()->subDays(14);

        $products = $this->seedCatalogAndPackings();

        DB::transaction(function () use ($user, $varamin, $chini, $receivedAt, $products) {
            $openingImport = $this->createFinanceImport(
                $user,
                'demo-opening-varamin.xlsx',
                FinanceImportPurpose::Opening,
                true,
                $receivedAt,
                [
                    ['code' => '901100', 'desc' => $products['901100'], 'qty' => 5],
                    ['code' => '901070', 'desc' => $products['901070'], 'qty' => 2],
                    ['code' => '901501', 'desc' => $products['901501'], 'qty' => 6],
                    ['code' => '008', 'desc' => 'کارتن مادر 79 پارچه فالکن', 'qty' => 20],
                ],
            );

            $openingReceipt = WarehouseInboundReceipt::query()->create([
                'receipt_number' => 'OPEN-DEMO-1',
                'warehouse_id' => $varamin->id,
                'created_by' => $user->id,
                'finance_inventory_import_id' => $openingImport->id,
                'status' => WarehouseReceiptStatus::Completed,
                'received_at' => $receivedAt,
                'notes' => 'موجودی اولیه دمو ('.self::DEMO_MARKER.')',
            ]);

            $units = [];
            $units = array_merge($units, $this->seedTwoCartonSet(
                $varamin,
                $openingReceipt,
                $openingImport,
                $user,
                '901100',
                $products['901100'],
                5,
                $receivedAt,
                5,
                5,
            ));

            $units = array_merge($units, $this->seedTwoCartonSet(
                $varamin,
                $openingReceipt,
                $openingImport,
                $user,
                '901070',
                $products['901070'],
                2,
                $receivedAt,
                2,
                2,
            ));

            $units = array_merge($units, $this->seedSingleCartons(
                $varamin,
                $openingReceipt,
                $openingImport,
                $user,
                '901501',
                $products['901501'],
                6,
                '0501',
                $receivedAt,
                6,
            ));

            $inboundReceipt = WarehouseInboundReceipt::query()->create([
                'receipt_number' => 'IN-DEMO-2',
                'warehouse_id' => $varamin->id,
                'created_by' => $user->id,
                'status' => WarehouseReceiptStatus::Completed,
                'received_at' => $receivedAt->copy()->addDays(3),
                'notes' => 'حواله ورود کارخانه دمو',
            ]);

            $inboundLine = WarehouseInboundLine::query()->create([
                'warehouse_inbound_receipt_id' => $inboundReceipt->id,
                'product_code' => '901100',
                'description' => $products['901100'],
                'quantity' => 2,
                'labels_small_printed' => 2,
                'labels_large_printed' => 2,
            ]);

            $units = array_merge($units, $this->seedTwoCartonSet(
                $varamin,
                $inboundReceipt,
                null,
                $user,
                '901100',
                $products['901100'],
                2,
                $receivedAt->copy()->addDays(3),
                2,
                2,
                $inboundLine,
            ));

            $transferReceipt = WarehouseTransferReceipt::query()->create([
                'receipt_number' => 'XFR-DEMO-1',
                'from_warehouse_id' => $varamin->id,
                'to_warehouse_id' => $chini->id,
                'created_by' => $user->id,
                'status' => WarehouseReceiptStatus::Completed,
                'transferred_at' => $receivedAt->copy()->addDays(5),
                'notes' => 'انتقال نمونه به چینی‌بازار',
            ]);

            WarehouseTransferLine::query()->create([
                'warehouse_transfer_receipt_id' => $transferReceipt->id,
                'product_code' => '901100',
                'description' => $products['901100'],
                'quantity_expected' => 3,
                'quantity_scanned' => 3,
            ]);

            $toMove = [
                'BRB-VR-DEMO0001-S',
                'BRB-VR-DEMO0001-L',
                'BRB-VR-DEMO0002-S',
            ];

            foreach ($toMove as $serial) {
                $unit = CartonUnit::query()->where('serial', $serial)->firstOrFail();
                $unit->update(['warehouse_id' => $chini->id]);
                CartonUnitEvent::query()->create([
                    'carton_unit_id' => $unit->id,
                    'event_type' => CartonEventType::Transferred,
                    'warehouse_id' => $chini->id,
                    'user_id' => $user->id,
                    'warehouse_transfer_receipt_id' => $transferReceipt->id,
                    'meta' => [
                        'receipt_number' => $transferReceipt->receipt_number,
                        'from_warehouse' => $varamin->name,
                        'to_warehouse' => $chini->name,
                    ],
                    'occurred_at' => $receivedAt->copy()->addDays(5),
                ]);
            }

            $outboundReceipt = WarehouseOutboundReceipt::query()->create([
                'receipt_number' => 'OUT-DEMO-1',
                'warehouse_id' => $varamin->id,
                'created_by' => $user->id,
                'status' => WarehouseReceiptStatus::Completed,
                'shipped_at' => $receivedAt->copy()->addDays(7),
                'notes' => 'خروج فروش دمو',
            ]);

            WarehouseOutboundLine::query()->create([
                'warehouse_outbound_receipt_id' => $outboundReceipt->id,
                'product_code' => '901501',
                'description' => $products['901501'],
                'quantity_expected' => 2,
                'quantity_scanned' => 2,
            ]);

            foreach (['BRB-VR-DEMO0501-N', 'BRB-VR-DEMO0502-N'] as $serial) {
                $unit = CartonUnit::query()->where('serial', $serial)->firstOrFail();
                $unit->update([
                    'status' => CartonUnitStatus::Shipped,
                    'warehouse_outbound_receipt_id' => $outboundReceipt->id,
                    'shipped_at' => $receivedAt->copy()->addDays(7),
                ]);
                CartonUnitEvent::query()->create([
                    'carton_unit_id' => $unit->id,
                    'event_type' => CartonEventType::Shipped,
                    'warehouse_id' => $varamin->id,
                    'user_id' => $user->id,
                    'warehouse_outbound_receipt_id' => $outboundReceipt->id,
                    'meta' => ['receipt_number' => $outboundReceipt->receipt_number],
                    'occurred_at' => $receivedAt->copy()->addDays(7),
                ]);
            }

            $warrantyUnit = CartonUnit::query()->where('serial', 'BRB-VR-DEMO0501-N')->firstOrFail();
            $warrantyUnit->update([
                'warranty_code' => 'WR-DEMO-000001',
                'warranty_customer_mobile' => '09121234567',
                'warranty_activated_at' => $receivedAt->copy()->addDays(8),
            ]);
            CartonUnitEvent::query()->create([
                'carton_unit_id' => $warrantyUnit->id,
                'event_type' => CartonEventType::WarrantyActivated,
                'warehouse_id' => $varamin->id,
                'user_id' => $user->id,
                'meta' => ['warranty_code' => 'WR-DEMO-000001', 'customer_mobile' => '09121234567'],
                'occurred_at' => $receivedAt->copy()->addDays(8),
            ]);

            $this->createFinanceImport(
                $user,
                'demo-periodic-varamin.xlsx',
                FinanceImportPurpose::Periodic,
                false,
                $receivedAt->copy()->addDays(10),
                [
                    ['code' => '901100', 'desc' => $products['901100'], 'qty' => 6],
                    ['code' => '901070', 'desc' => $products['901070'], 'qty' => 2],
                    ['code' => '901501', 'desc' => $products['901501'], 'qty' => 4],
                ],
            );

            $this->trySamplePdf($units, $openingReceipt->receipt_number, $receivedAt);
        });

        $this->command?->info('سیدر دمو انبار آماده شد ('.self::DEMO_MARKER.').');
        $this->command?->line('نمونه سریال‌ها برای اسکن:');
        foreach (self::$sampleSerials as $serial) {
            $this->command?->line('  - '.$serial);
        }
        $this->command?->line('ایمپورت موجودی اولیه: demo-opening-varamin.xlsx — از پنل می‌توانید دوباره PDF چاپ کنید.');
    }

    /**
     * @return array<string, string>
     */
    private function seedCatalogAndPackings(): array
    {
        $rows = [
            '901100' => 'فالکن مارشال نیوبن 110پارچه(79+31) 12نفره بانی فلو طلایی',
            '901070' => 'ست دمو 110پارچه(70+40) 18نفره نمونه',
            '901501' => 'قوری چینی تک‌کارتن دمو 12 عددی',
        ];

        foreach ($rows as $code => $description) {
            CatalogProduct::query()->updateOrCreate(
                ['product_code' => $code],
                ['description' => $description, 'unit' => 'عدد'],
            );
        }

        CatalogProductPacking::query()->updateOrCreate(
            ['product_code' => '901100'],
            [
                'packing_type' => WarehousePackingType::TwoCarton,
                'small_pieces' => 31,
                'large_pieces' => 79,
                'confirmed' => true,
            ],
        );
        CatalogProductPacking::query()->updateOrCreate(
            ['product_code' => '901070'],
            [
                'packing_type' => WarehousePackingType::TwoCarton,
                'small_pieces' => 70,
                'large_pieces' => 40,
                'confirmed' => true,
            ],
        );
        CatalogProductPacking::query()->updateOrCreate(
            ['product_code' => '901501'],
            [
                'packing_type' => WarehousePackingType::Single,
                'small_pieces' => null,
                'large_pieces' => null,
                'confirmed' => true,
            ],
        );

        return $rows;
    }

    /**
     * @param  list<array{code: string, desc: string, qty: int|float}>  $lines
     */
    private function createFinanceImport(
        User $user,
        string $filename,
        FinanceImportPurpose $purpose,
        bool $skipReconcile,
        \Illuminate\Support\Carbon $importedAt,
        array $lines,
    ): FinanceInventoryImport {
        $stored = 'finance-imports/'.self::DEMO_MARKER.'/'.$filename;
        Storage::disk('local')->put($stored, "کد کالا\tشرح کالا\tمانده\nplaceholder\n");

        $import = FinanceInventoryImport::query()->create([
            'uploaded_by' => $user->id,
            'original_filename' => $filename,
            'stored_path' => $stored,
            'purpose' => $purpose,
            'skip_reconciliation' => $skipReconcile,
            'imported_at' => $importedAt,
            'line_count' => count($lines),
        ]);

        foreach ($lines as $line) {
            if (str_contains($line['desc'], 'کارتن مادر') || $line['code'] === '008') {
                continue;
            }
            FinanceInventoryLine::query()->create([
                'finance_inventory_import_id' => $import->id,
                'product_code' => $line['code'],
                'description' => $line['desc'],
                'quantity' => $line['qty'],
            ]);
        }

        return $import;
    }

    /**
     * @return list<CartonUnit>
     */
    private function seedTwoCartonSet(
        Warehouse $warehouse,
        WarehouseInboundReceipt $receipt,
        ?FinanceInventoryImport $import,
        User $user,
        string $productCode,
        string $description,
        int $sets,
        \Illuminate\Support\Carbon $receivedAt,
        int $smallPrinted,
        int $largePrinted,
        ?WarehouseInboundLine $existingLine = null,
    ): array {
        $line = $existingLine ?? WarehouseInboundLine::query()->firstOrCreate(
            [
                'warehouse_inbound_receipt_id' => $receipt->id,
                'product_code' => $productCode,
            ],
            [
                'description' => $description,
                'quantity' => $sets,
                'labels_small_printed' => $smallPrinted,
                'labels_large_printed' => $largePrinted,
            ],
        );

        $created = [];
        for ($i = 1; $i <= $sets; $i++) {
            $this->twoCartonPairCounter++;
            $pairId = str_pad((string) $this->twoCartonPairCounter, 4, '0', STR_PAD_LEFT);
            foreach ([CartonHalfRole::Small, CartonHalfRole::Large] as $role) {
                $serial = sprintf(
                    'BRB-%s-DEMO%s-%s',
                    $warehouse->code,
                    $pairId,
                    $role === CartonHalfRole::Small ? 'S' : 'L',
                );
                $unit = CartonUnit::query()->create([
                    'serial' => $serial,
                    'product_code' => $productCode,
                    'half_role' => $role,
                    'warehouse_id' => $warehouse->id,
                    'status' => CartonUnitStatus::InStock,
                    'finance_inventory_import_id' => $import?->id,
                    'warehouse_inbound_receipt_id' => $receipt->id,
                    'warehouse_inbound_line_id' => $line->id,
                    'received_at' => $receivedAt,
                ]);
                CartonUnitEvent::query()->create([
                    'carton_unit_id' => $unit->id,
                    'event_type' => CartonEventType::Received,
                    'warehouse_id' => $warehouse->id,
                    'user_id' => $user->id,
                    'warehouse_inbound_receipt_id' => $receipt->id,
                    'meta' => ['receipt_number' => $receipt->receipt_number],
                    'occurred_at' => $receivedAt,
                ]);
                $created[] = $unit;
            }
        }

        return $created;
    }

    /**
     * @return list<CartonUnit>
     */
    private function seedSingleCartons(
        Warehouse $warehouse,
        WarehouseInboundReceipt $receipt,
        ?FinanceInventoryImport $import,
        User $user,
        string $productCode,
        string $description,
        int $count,
        string $batch,
        \Illuminate\Support\Carbon $receivedAt,
        int $printed,
    ): array {
        $line = WarehouseInboundLine::query()->firstOrCreate(
            [
                'warehouse_inbound_receipt_id' => $receipt->id,
                'product_code' => $productCode,
            ],
            [
                'description' => $description,
                'quantity' => $count,
                'labels_single_printed' => $printed,
            ],
        );

        $created = [];
        for ($i = 1; $i <= $count; $i++) {
            $serial = sprintf('BRB-%s-DEMO%s-%02d-N', $warehouse->code, $batch, $i);
            $unit = CartonUnit::query()->create([
                'serial' => $serial,
                'product_code' => $productCode,
                'half_role' => CartonHalfRole::Single,
                'warehouse_id' => $warehouse->id,
                'status' => CartonUnitStatus::InStock,
                'finance_inventory_import_id' => $import?->id,
                'warehouse_inbound_receipt_id' => $receipt->id,
                'warehouse_inbound_line_id' => $line->id,
                'received_at' => $receivedAt,
            ]);
            CartonUnitEvent::query()->create([
                'carton_unit_id' => $unit->id,
                'event_type' => CartonEventType::Received,
                'warehouse_id' => $warehouse->id,
                'user_id' => $user->id,
                'warehouse_inbound_receipt_id' => $receipt->id,
                'meta' => ['receipt_number' => $receipt->receipt_number],
                'occurred_at' => $receivedAt,
            ]);
            $created[] = $unit;
        }

        return $created;
    }

    /**
     * @param  list<CartonUnit>  $units
     */
    private function trySamplePdf(array $units, string $receiptNumber, \Illuminate\Support\Carbon $receivedAt): void
    {
        if (! extension_loaded('gd')) {
            return;
        }

        $packings = CatalogProductPacking::query()->whereIn('product_code', ['901100', '901501'])->get()->keyBy('product_code');
        $labels = [];
        foreach (array_slice($units, 0, 6) as $unit) {
            $unit->load('warehouse');
            $packing = $packings->get($unit->product_code);
            if ($packing === null) {
                continue;
            }
            $labels[] = [
                'serial' => $unit->serial,
                'product_code' => $unit->product_code,
                'description' => CatalogProduct::query()->where('product_code', $unit->product_code)->value('description'),
                'half_role' => $unit->half_role,
                'small_pieces' => $packing->small_pieces,
                'large_pieces' => $packing->large_pieces,
                'warehouse_name' => $unit->warehouse->name,
                'receipt_number' => $receiptNumber,
                'received_at' => $receivedAt->format('Y-m-d H:i'),
            ];
        }

        if ($labels === []) {
            return;
        }

        try {
            app(CartonLabelPdfGenerator::class)->generateToStoragePath(
                $labels,
                'warehouse-labels/'.self::DEMO_MARKER.'/sample-opening-labels.pdf',
            );
        } catch (\Throwable) {
            // PDF اختیاری در سیدر
        }
    }

    public static function purgeDemoData(): void
    {
        CartonUnit::query()->where('serial', 'like', 'BRB-%-DEMO%')->delete();

        $inboundIds = WarehouseInboundReceipt::query()
            ->whereIn('receipt_number', ['OPEN-DEMO-1', 'IN-DEMO-2'])
            ->pluck('id');
        WarehouseInboundLine::query()->whereIn('warehouse_inbound_receipt_id', $inboundIds)->delete();
        WarehouseInboundReceipt::query()->whereIn('id', $inboundIds)->delete();

        $xfer = WarehouseTransferReceipt::query()->where('receipt_number', 'XFR-DEMO-1')->first();
        if ($xfer !== null) {
            WarehouseTransferLine::query()->where('warehouse_transfer_receipt_id', $xfer->id)->delete();
            $xfer->delete();
        }

        $out = WarehouseOutboundReceipt::query()->where('receipt_number', 'OUT-DEMO-1')->first();
        if ($out !== null) {
            WarehouseOutboundLine::query()->where('warehouse_outbound_receipt_id', $out->id)->delete();
            $out->delete();
        }

        $imports = FinanceInventoryImport::query()->where('stored_path', 'like', '%'.self::DEMO_MARKER.'%')->pluck('id');
        FinanceInventoryLine::query()->whereIn('finance_inventory_import_id', $imports)->delete();
        FinanceInventoryImport::query()->whereIn('id', $imports)->delete();

        Storage::disk('local')->deleteDirectory('finance-imports/'.self::DEMO_MARKER);
        Storage::disk('local')->deleteDirectory('warehouse-labels/'.self::DEMO_MARKER);
    }
}