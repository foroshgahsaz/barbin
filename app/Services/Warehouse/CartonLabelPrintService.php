<?php

namespace App\Services\Warehouse;

use App\Enums\CartonEventType;
use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehousePackingType;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\CartonUnitEvent;
use App\Models\CatalogProductPacking;
use App\Models\FinanceInventoryImport;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseInboundLine;
use App\Models\WarehouseInboundReceipt;
use App\Support\JalaliDate;
use App\Support\Warehouse\InboundLineLabelStatus;
use App\Support\Warehouse\LabelZplPrintJob;
use App\Support\WarehouseLabelStorage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CartonLabelPrintService
{
    public function __construct(
        private ProductPackingResolver $packingResolver,
        private ProductCartonContentDefinitionService $contentDefinitions,
        private CartonSerialGenerator $serialGenerator,
        private CartonLabelPdfGenerator $pdfGenerator,
        private CartonLabelThermalPdfGenerator $thermalPdfGenerator,
        private CartonLabelZplGenerator $zplGenerator,
    ) {}

    /**
     * @return array{token: string, count: int}
     */
    public function prepareZplJobForFinanceImport(
        FinanceInventoryImport $import,
        User $user,
        CartonHalfRole $halfRole,
    ): array {
        $warehouse = Warehouse::central() ?? throw new \RuntimeException('انبار مرکزی تعریف نشده است.');

        $receipt = WarehouseInboundReceipt::query()->firstOrCreate(
            [
                'finance_inventory_import_id' => $import->id,
            ],
            [
                'receipt_number' => 'OPEN-'.$import->id,
                'warehouse_id' => $warehouse->id,
                'created_by' => $user->id,
                'status' => WarehouseReceiptStatus::Labeling,
                'received_at' => $import->imported_at,
                'notes' => 'موجودی اولیه از ایمپورت مالی #'.$import->id,
            ],
        );

        $import->load('lines');
        $labels = [];
        $unitIds = [];

        foreach ($import->lines as $line) {
            $inboundLine = WarehouseInboundLine::query()->firstOrCreate(
                [
                    'warehouse_inbound_receipt_id' => $receipt->id,
                    'product_code' => $line->product_code,
                ],
                [
                    'description' => $line->description,
                    'quantity' => (int) $line->quantity,
                ],
            );

            $inboundLine = $inboundLine->fresh();
            $labels = array_merge($labels, $this->labelsForInboundLineRole($inboundLine, $user, $halfRole, $import));
            $unitIds = array_merge($unitIds, $this->unitsForLineRole($inboundLine, $halfRole)->pluck('id')->all());
        }

        if ($labels === []) {
            throw new \InvalidArgumentException('برچسبی برای چاپ نیست (نوع نیمه یا تعداد را بررسی کنید).');
        }

        return $this->issueZplJob($labels, $unitIds, $user);
    }

    /**
     * @return array{token: string, count: int}
     */
    public function prepareZplJobForInboundLineRole(
        WarehouseInboundLine $line,
        User $user,
        CartonHalfRole $halfRole,
        bool $ensureSerials = true,
    ): array {
        $line->load('receipt');
        $packing = $this->packingResolver->forProductCode($line->product_code);
        if ($this->countForRole($packing, $halfRole, (int) $line->quantity) === 0) {
            throw new \InvalidArgumentException('این کالا برای این نیمه برچسب ندارد.');
        }

        $this->reconcileInboundLineSerialCounts($line);
        if ($ensureSerials) {
            $this->ensureInboundLineUnits($line, $user, $halfRole);
        }

        $expected = $this->countForRole($packing, $halfRole, (int) $line->quantity);
        $actual = $this->unitsForLineRole($line, $halfRole)->count();
        if ($actual < $expected) {
            throw new \InvalidArgumentException(
                "سریال کافی نیست ({$actual}/{$expected}). ابتدا «تولید بارکد» را بزنید.",
            );
        }

        $labels = $this->labelsFromExistingUnits($line, $halfRole);
        $unitIds = $this->unitsForLineRole($line, $halfRole)->pluck('id')->all();

        return $this->issueZplJob($labels, $unitIds, $user);
    }

    /**
     * @return array{token: string, count: int}
     */
    public function prepareZplJobForInboundLineCombined(WarehouseInboundLine $line, User $user): array
    {
        $line->load('receipt');
        $labels = [];
        $unitIds = [];

        foreach (InboundLineLabelStatus::halvesFor($line) as $half) {
            if (! $half['complete']) {
                throw new \InvalidArgumentException(
                    "سریال کامل نیست ({$half['label']}: {$half['actual']}/{$half['expected']}).",
                );
            }
            $role = CartonHalfRole::from($half['role']);
            $labels = array_merge($labels, $this->labelsFromExistingUnits($line, $role));
            $unitIds = array_merge($unitIds, $this->unitsForLineRole($line, $role)->pluck('id')->all());
        }

        if ($labels === []) {
            throw new \InvalidArgumentException('برچسبی برای این ردیف تعریف نشده است.');
        }

        return $this->issueZplJob($labels, $unitIds, $user);
    }

    /**
     * @param  list<int>  $cartonUnitIds
     */
    public function markCartonUnitsLabelPrinted(array $cartonUnitIds, User $user): int
    {
        $marked = 0;
        $now = now();

        DB::transaction(function () use ($cartonUnitIds, $user, $now, &$marked): void {
            $units = CartonUnit::query()->whereIn('id', $cartonUnitIds)->lockForUpdate()->get();
            foreach ($units as $unit) {
                if ($unit->label_printed_at !== null) {
                    continue;
                }
                $unit->update(['label_printed_at' => $now]);
                CartonUnitEvent::query()->create([
                    'carton_unit_id' => $unit->id,
                    'event_type' => CartonEventType::LabelPrinted,
                    'warehouse_id' => $unit->warehouse_id,
                    'user_id' => $user->id,
                    'warehouse_inbound_receipt_id' => $unit->warehouse_inbound_receipt_id,
                    'meta' => ['serial' => $unit->serial],
                    'occurred_at' => $now,
                ]);
                $marked++;
            }
        });

        return $marked;
    }

    /**
     * @param  list<array<string, mixed>>  $labels
     * @param  list<int>  $cartonUnitIds
     * @return array{token: string, count: int, delivery: 'inline'|'fetch', inline_zpl: ?string}
     */
    private function issueZplJob(array $labels, array $cartonUnitIds, User $user): array
    {
        $zpl = $this->zplGenerator->render($labels);

        return LabelZplPrintJob::issue($zpl, $cartonUnitIds, $user->id);
    }

    /**
     * @return array{path: string, relative: string, count: int}
     */
    public function printForFinanceImport(
        FinanceInventoryImport $import,
        User $user,
        CartonHalfRole $halfRole,
    ): array {
        $warehouse = Warehouse::central() ?? throw new \RuntimeException('انبار مرکزی تعریف نشده است.');

        $receipt = WarehouseInboundReceipt::query()->firstOrCreate(
            [
                'finance_inventory_import_id' => $import->id,
            ],
            [
                'receipt_number' => 'OPEN-'.$import->id,
                'warehouse_id' => $warehouse->id,
                'created_by' => $user->id,
                'status' => WarehouseReceiptStatus::Labeling,
                'received_at' => $import->imported_at,
                'notes' => 'موجودی اولیه از ایمپورت مالی #'.$import->id,
            ],
        );

        $import->load('lines');
        $labels = [];
        $receivedAtLabel = JalaliDate::format($import->imported_at, 'Y/m/d H:i');

        foreach ($import->lines as $line) {
            $inboundLine = WarehouseInboundLine::query()->firstOrCreate(
                [
                    'warehouse_inbound_receipt_id' => $receipt->id,
                    'product_code' => $line->product_code,
                ],
                [
                    'description' => $line->description,
                    'quantity' => (int) $line->quantity,
                ],
            );

            $labels = array_merge(
                $labels,
                $this->labelsForInboundLineRole($inboundLine->fresh(), $user, $halfRole, $import),
            );
        }

        if ($labels === []) {
            throw new \InvalidArgumentException('برچسبی برای چاپ نیست (نوع نیمه یا تعداد را بررسی کنید).');
        }

        return $this->storePdf($labels, 'warehouse-labels/opening-'.$import->id.'-'.$halfRole->value.'-'.now()->timestamp.'.pdf');
    }

    /**
     * @return array{path: string, relative: string, count: int}
     */
    public function printForInboundLine(
        WarehouseInboundLine $line,
        User $user,
        CartonHalfRole $halfRole,
        int $quantity,
    ): array {
        return $this->producePdfForInboundLineRole($line, $user, $halfRole);
    }

    /**
     * تولید سریال‌های کم‌مانده (در صورت نیاز) و ساخت PDF.
     *
     * @return array{path: string, relative: string, count: int}
     */
    public function producePdfForInboundLineRole(
        WarehouseInboundLine $line,
        User $user,
        CartonHalfRole $halfRole,
    ): array {
        $line->load('receipt');
        $packing = $this->packingResolver->forProductCode($line->product_code);
        if ($this->countForRole($packing, $halfRole, (int) $line->quantity) === 0) {
            throw new \InvalidArgumentException('این کالا برای این نیمه برچسب ندارد.');
        }

        $this->reconcileInboundLineSerialCounts($line);
        $this->ensureInboundLineUnits($line, $user, $halfRole);

        return $this->downloadPdfForInboundLineRole($line, $halfRole);
    }

    /**
     * فقط PDF از سریال‌های موجود — بدون ایجاد سریال جدید.
     *
     * @return array{path: string, relative: string, count: int}
     */
    public function downloadPdfForInboundLineRole(
        WarehouseInboundLine $line,
        CartonHalfRole $halfRole,
    ): array {
        $line->load('receipt');
        $packing = $this->packingResolver->forProductCode($line->product_code);
        $expected = $this->countForRole($packing, $halfRole, (int) $line->quantity);
        if ($expected === 0) {
            throw new \InvalidArgumentException('این کالا برای این نیمه برچسب ندارد.');
        }

        $actual = $this->unitsForLineRole($line, $halfRole)->count();
        if ($actual < $expected) {
            throw new \InvalidArgumentException(
                "سریال کافی نیست ({$actual}/{$expected}). یک‌بار «تولید سریال» یا دکمه تولید همان نیمه را بزنید.",
            );
        }

        $labels = $this->labelsFromExistingUnits($line, $halfRole);
        $receipt = $line->receipt;

        return $this->storePdf(
            $labels,
            'warehouse-labels/inbound-'.$receipt->id.'-'.$line->id.'-'.$halfRole->value.'-'.now()->timestamp.'.pdf',
        );
    }

    /**
     * PDF حرارتی: هر صفحه = یک لیبل 100×60 mm (چاپ از درایور Zebra در ویندوز).
     *
     * @return array{path: string, relative: string, count: int}
     */
    public function downloadThermalPdfForInboundLineRole(
        WarehouseInboundLine $line,
        CartonHalfRole $halfRole,
    ): array {
        $line->load('receipt');
        $packing = $this->packingResolver->forProductCode($line->product_code);
        $expected = $this->countForRole($packing, $halfRole, (int) $line->quantity);
        if ($expected === 0) {
            throw new \InvalidArgumentException('این کالا برای این نیمه برچسب ندارد.');
        }

        $actual = $this->unitsForLineRole($line, $halfRole)->count();
        if ($actual < $expected) {
            throw new \InvalidArgumentException(
                "سریال کافی نیست ({$actual}/{$expected}). ابتدا سریال تولید کنید.",
            );
        }

        $labels = $this->labelsFromExistingUnits($line, $halfRole);
        $receipt = $line->receipt;

        return $this->storeThermalPdf(
            $labels,
            'warehouse-labels/thermal-inbound-'.$receipt->id.'-'.$line->id.'-'.$halfRole->value.'-'.now()->timestamp.'.pdf',
        );
    }

    /**
     * @return array{path: string, relative: string, count: int}
     */
    public function downloadThermalPdfForInboundLineCombined(WarehouseInboundLine $line): array
    {
        $line->load('receipt');
        $labels = [];

        foreach (InboundLineLabelStatus::halvesFor($line) as $half) {
            if (! $half['complete']) {
                throw new \InvalidArgumentException(
                    "سریال کامل نیست ({$half['label']}: {$half['actual']}/{$half['expected']}).",
                );
            }
            $role = CartonHalfRole::from($half['role']);
            $labels = array_merge($labels, $this->labelsFromExistingUnits($line, $role));
        }

        if ($labels === []) {
            throw new \InvalidArgumentException('برچسبی برای این ردیف تعریف نشده است.');
        }

        $receipt = $line->receipt;

        return $this->storeThermalPdf(
            $labels,
            'warehouse-labels/thermal-inbound-'.$receipt->id.'-'.$line->id.'-all-'.now()->timestamp.'.pdf',
        );
    }

    /**
     * یک PDF شامل همه نیمه‌های این ردیف (مثلاً ۲ کوچک + ۲ بزرگ = ۴ برچسب).
     *
     * @return array{path: string, relative: string, count: int}
     */
    public function downloadPdfForInboundLineCombined(WarehouseInboundLine $line): array
    {
        $line->load('receipt');
        $labels = [];

        foreach (InboundLineLabelStatus::halvesFor($line) as $half) {
            if (! $half['complete']) {
                throw new \InvalidArgumentException(
                    "سریال کامل نیست ({$half['label']}: {$half['actual']}/{$half['expected']}).",
                );
            }
            $role = CartonHalfRole::from($half['role']);
            $labels = array_merge($labels, $this->labelsFromExistingUnits($line, $role));
        }

        if ($labels === []) {
            throw new \InvalidArgumentException('برچسبی برای این ردیف تعریف نشده است.');
        }

        $receipt = $line->receipt;

        return $this->storePdf(
            $labels,
            'warehouse-labels/inbound-'.$receipt->id.'-'.$line->id.'-all-'.now()->timestamp.'.pdf',
        );
    }

    public function ensureInboundLineRoleSerials(
        WarehouseInboundLine $line,
        User $user,
        CartonHalfRole $halfRole,
    ): int {
        $line->load('receipt.warehouse');
        $this->reconcileInboundLineSerialCounts($line);

        return $this->ensureInboundLineUnits($line, $user, $halfRole);
    }

    public function generateSerialsForInboundLine(WarehouseInboundLine $line, User $user): int
    {
        $line->load('receipt.warehouse');
        $this->reconcileInboundLineSerialCounts($line);

        $packing = $this->packingResolver->forProductCode($line->product_code);
        $roles = $packing->packing_type === WarehousePackingType::Single
            ? [CartonHalfRole::Single]
            : [CartonHalfRole::Small, CartonHalfRole::Large];

        $created = 0;
        foreach ($roles as $role) {
            $created += $this->ensureInboundLineUnits($line, $user, $role);
        }

        $this->syncLabelCountersFromUnits($line->fresh());

        return $created;
    }

    /**
     * حذف سریال اضافی (از باگ چاپ تکراری) و هم‌تراز کردن شمارنده‌ها با تعداد حواله.
     */
    public function reconcileInboundLineSerialCounts(WarehouseInboundLine $line): void
    {
        $line->load('receipt');
        $packing = $this->packingResolver->forProductCode($line->product_code);
        $quantity = (int) $line->quantity;

        $roles = $packing->packing_type === WarehousePackingType::Single
            ? [CartonHalfRole::Single]
            : [CartonHalfRole::Small, CartonHalfRole::Large];

        foreach ($roles as $role) {
            $expected = $this->countForRole($packing, $role, $quantity);
            $this->trimExcessInStockUnits($line, $role, $expected);
        }

        $this->syncLabelCountersFromUnits($line->fresh());
    }

    /**
     * @return list<array{serial: string, product_code: string, description: ?string, half_role: CartonHalfRole, small_pieces: ?int, large_pieces: ?int, warehouse_name: string, receipt_number: ?string, received_at: string}>
     */
    private function labelsForInboundLineRole(
        WarehouseInboundLine $line,
        User $user,
        CartonHalfRole $halfRole,
        ?FinanceInventoryImport $import = null,
    ): array {
        if ($this->countForRole($this->packingResolver->forProductCode($line->product_code), $halfRole, (int) $line->quantity) === 0) {
            return [];
        }

        $this->reconcileInboundLineSerialCounts($line);
        $this->ensureInboundLineUnits($line, $user, $halfRole, $import);

        $line->load('receipt.warehouse');
        $packing = $this->packingResolver->forProductCode($line->product_code);
        $receivedAtLabel = JalaliDate::format($line->receipt->received_at ?? now(), 'Y/m/d H:i');

        return $this->labelsFromExistingUnits($line, $halfRole);
    }

    /**
     * @return list<array{serial: string, product_code: string, description: ?string, half_role: CartonHalfRole, small_pieces: ?int, large_pieces: ?int, warehouse_name: string, receipt_number: ?string, received_at: string}>
     */
    private function labelsFromExistingUnits(WarehouseInboundLine $line, CartonHalfRole $halfRole): array
    {
        $line->load('receipt.warehouse');
        $packing = $this->packingResolver->forProductCode($line->product_code);
        $receivedAtLabel = JalaliDate::format($line->receipt->received_at ?? now(), 'Y/m/d H:i');

        return $this->unitsForLineRole($line, $halfRole)
            ->map(fn (CartonUnit $unit) => $this->labelPayload($unit, $packing, $line->receipt->receipt_number, $receivedAtLabel))
            ->all();
    }

    private function ensureInboundLineUnits(
        WarehouseInboundLine $line,
        User $user,
        CartonHalfRole $halfRole,
        ?FinanceInventoryImport $import = null,
    ): int {
        $line->load('receipt.warehouse');
        $receipt = $line->receipt;
        $warehouse = $receipt->warehouse;
        $packing = $this->packingResolver->forProductCode($line->product_code);
        $remaining = $this->remainingForLineRole($line, $packing, $halfRole, (int) $line->quantity);

        if ($remaining === 0) {
            return 0;
        }

        $receivedAtLabel = JalaliDate::format($receipt->received_at ?? now(), 'Y/m/d H:i');

        DB::transaction(function () use ($remaining, $warehouse, $line, $halfRole, $packing, $receipt, $user, $receivedAtLabel, $import) {
            for ($i = 0; $i < $remaining; $i++) {
                $this->createUnit(
                    $warehouse,
                    $line->product_code,
                    $halfRole,
                    $packing,
                    $receipt,
                    $line,
                    $import,
                    $user,
                    $receivedAtLabel,
                );
            }
            if ($receipt->status === WarehouseReceiptStatus::Draft) {
                $receipt->update(['status' => WarehouseReceiptStatus::Labeling]);
            }
        });

        $this->syncLabelCountersFromUnits($line->fresh());

        return $remaining;
    }

    private function remainingForLineRole(
        WarehouseInboundLine $line,
        CatalogProductPacking $packing,
        CartonHalfRole $halfRole,
        int $quantity,
    ): int {
        $expected = $this->countForRole($packing, $halfRole, $quantity);
        if ($expected === 0) {
            return 0;
        }

        $already = $this->unitsForLineRole($line, $halfRole)->count();

        return max(0, $expected - $already);
    }

    private function trimExcessInStockUnits(WarehouseInboundLine $line, CartonHalfRole $halfRole, int $expected): int
    {
        $units = $this->unitsForLineRole($line, $halfRole);
        if ($units->count() <= $expected) {
            return 0;
        }

        $removed = 0;
        foreach ($units->slice($expected) as $unit) {
            if ($unit->status !== CartonUnitStatus::InStock) {
                continue;
            }
            CartonUnitEvent::query()->where('carton_unit_id', $unit->id)->delete();
            $unit->delete();
            $removed++;
        }

        return $removed;
    }

    private function syncLabelCountersFromUnits(WarehouseInboundLine $line): void
    {
        $line->update([
            'labels_small_printed' => CartonUnit::query()
                ->where('warehouse_inbound_line_id', $line->id)
                ->where('half_role', CartonHalfRole::Small)
                ->count(),
            'labels_large_printed' => CartonUnit::query()
                ->where('warehouse_inbound_line_id', $line->id)
                ->where('half_role', CartonHalfRole::Large)
                ->count(),
            'labels_single_printed' => CartonUnit::query()
                ->where('warehouse_inbound_line_id', $line->id)
                ->where('half_role', CartonHalfRole::Single)
                ->count(),
        ]);
    }

    /**
     * @return Collection<int, CartonUnit>
     */
    private function unitsForLineRole(WarehouseInboundLine $line, CartonHalfRole $halfRole): Collection
    {
        return CartonUnit::query()
            ->where('warehouse_inbound_line_id', $line->id)
            ->where('half_role', $halfRole)
            ->orderBy('id')
            ->get();
    }

    private function countForRole(CatalogProductPacking $packing, CartonHalfRole $halfRole, int $quantity): int
    {
        if ($packing->packing_type === WarehousePackingType::Single) {
            return $halfRole === CartonHalfRole::Single ? $quantity : 0;
        }

        return match ($halfRole) {
            CartonHalfRole::Small, CartonHalfRole::Large => $quantity,
            CartonHalfRole::Single => 0,
        };
    }

    private function createUnit(
        Warehouse $warehouse,
        string $productCode,
        CartonHalfRole $halfRole,
        CatalogProductPacking $packing,
        WarehouseInboundReceipt $receipt,
        WarehouseInboundLine $line,
        ?FinanceInventoryImport $import,
        User $user,
        string $receivedAtLabel,
    ): CartonUnit {
        if ($packing->packing_type === WarehousePackingType::Single) {
            $halfRole = CartonHalfRole::Single;
        }

        $this->contentDefinitions->requireDefined($productCode, $halfRole);

        $serial = $this->serialGenerator->generate($warehouse, $halfRole);
        $unit = CartonUnit::query()->create([
            'serial' => $serial,
            'product_code' => $productCode,
            'half_role' => $halfRole,
            'warehouse_id' => $warehouse->id,
            'status' => CartonUnitStatus::InStock,
            'finance_inventory_import_id' => $import?->id,
            'warehouse_inbound_receipt_id' => $receipt->id,
            'warehouse_inbound_line_id' => $line->id,
            'received_at' => $receipt->received_at ?? now(),
        ]);

        CartonUnitEvent::query()->create([
            'carton_unit_id' => $unit->id,
            'event_type' => CartonEventType::Received,
            'warehouse_id' => $warehouse->id,
            'user_id' => $user->id,
            'warehouse_inbound_receipt_id' => $receipt->id,
            'meta' => ['receipt_number' => $receipt->receipt_number],
            'occurred_at' => now(),
        ]);

        return $unit;
    }

    /**
     * @return array{serial: string, product_code: string, description: ?string, half_role: CartonHalfRole, small_pieces: ?int, large_pieces: ?int, warehouse_name: string, receipt_number: ?string, received_at: string}
     */
    private function labelPayload(CartonUnit $unit, CatalogProductPacking $packing, ?string $receiptNumber, string $receivedAt): array
    {
        $unit->load('warehouse');

        return [
            'serial' => $unit->serial,
            'product_code' => $unit->product_code,
            'description' => $this->pdfGenerator->descriptionForCode($unit->product_code, $unit->inboundReceipt?->lines()->where('product_code', $unit->product_code)->value('description')),
            'half_role' => $unit->half_role,
            'small_pieces' => $packing->small_pieces,
            'large_pieces' => $packing->large_pieces,
            'warehouse_name' => $unit->warehouse->name,
            'receipt_number' => $receiptNumber,
            'received_at' => $receivedAt,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $labels
     * @return array{path: string, relative: string, count: int}
     */
    private function storePdf(array $labels, string $relative): array
    {
        $binary = $this->pdfGenerator->renderPdfBinary($labels);
        $token = WarehouseLabelStorage::put($relative, $binary);

        return [
            'path' => WarehouseLabelStorage::absolute($token) ?? '',
            'relative' => $token,
            'count' => count($labels),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $labels
     * @return array{path: string, relative: string, count: int}
     */
    private function storeThermalPdf(array $labels, string $relative): array
    {
        $binary = $this->thermalPdfGenerator->renderPdfBinary($labels);
        $token = WarehouseLabelStorage::put($relative, $binary);

        return [
            'path' => WarehouseLabelStorage::absolute($token) ?? '',
            'relative' => $token,
            'count' => count($labels),
        ];
    }

    /**
     * @return array{path: string, relative: string, count: int}
     */
    public function printForCartonUnit(CartonUnit $unit, User $user): array
    {
        $unit->load('warehouse', 'inboundReceipt');
        $packing = $this->packingResolver->forProductCode($unit->product_code);
        $receivedAtLabel = JalaliDate::format($unit->received_at, 'Y/m/d H:i');
        $receiptNumber = $unit->inboundReceipt?->receipt_number;
        $labels = [$this->labelPayload($unit, $packing, $receiptNumber, $receivedAtLabel)];

        return $this->storePdf($labels, 'warehouse-labels/unit-'.$unit->id.'-'.now()->timestamp.'.pdf');
    }
}