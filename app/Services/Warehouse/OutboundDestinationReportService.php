<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\WarehousePackingType;
use App\Models\CartonUnit;
use App\Models\CatalogProduct;
use App\Models\CatalogProductPacking;
use App\Models\InventorySnapshot;
use App\Support\JalaliDate;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OutboundDestinationReportService
{
    public const NONE_KEY = '__none__';

    /**
     * @return array{
     *     from: string,
     *     to: string,
     *     snapshot_label: ?string,
     *     totals: array{destinations: int, receipts: int, cartons: int, sets: int, purchase_value: float, unpriced_sets: int, incomplete_pairs: int, missing_destination_receipts: int},
     *     destinations: list<array<string, mixed>>
     * }
     */
    public function summarize(
        CarbonInterface $from,
        CarbonInterface $to,
        ?int $warehouseId = null,
        ?string $search = null,
    ): array {
        $units = $this->shippedUnits($from, $to, $warehouseId);
        $prices = $this->purchasePrices();
        $packing = $this->packingMap($units->pluck('product_code')->unique()->all());
        $descriptions = $this->descriptions($units->pluck('product_code')->unique()->all());

        $grouped = $units->groupBy(fn (CartonUnit $unit) => $this->destinationKey($unit->outboundReceipt?->destination));

        $destinations = [];
        foreach ($grouped as $key => $destinationUnits) {
            $row = $this->aggregateUnits($destinationUnits, $prices, $packing, $descriptions);
            $row['key'] = (string) $key;
            $row['destination'] = $key === self::NONE_KEY ? 'بدون مقصد' : (string) $key;
            $destinations[] = $row;
        }

        usort($destinations, fn (array $a, array $b) => $b['purchase_value'] <=> $a['purchase_value'] ?: $b['cartons'] <=> $a['cartons']);

        $search = trim((string) $search);
        if ($search !== '') {
            $destinations = array_values(array_filter(
                $destinations,
                fn (array $row) => mb_stripos($row['destination'], $search) !== false,
            ));
        }

        $snapshot = InventorySnapshot::latestConfirmed();

        return [
            'from' => Carbon::parse($from)->toDateString(),
            'to' => Carbon::parse($to)->toDateString(),
            'snapshot_label' => $snapshot?->recorded_at !== null
                ? JalaliDate::format($snapshot->recorded_at, 'Y/m/d H:i')
                : null,
            'totals' => [
                'destinations' => count($destinations),
                'receipts' => (int) collect($destinations)->sum('receipts'),
                'cartons' => (int) collect($destinations)->sum('cartons'),
                'sets' => (int) collect($destinations)->sum('sets'),
                'purchase_value' => (float) collect($destinations)->sum('purchase_value'),
                'unpriced_sets' => (int) collect($destinations)->sum('unpriced_sets'),
                'incomplete_pairs' => (int) collect($destinations)->sum('incomplete_pairs'),
                'missing_destination_receipts' => (int) (collect($destinations)->firstWhere('key', self::NONE_KEY)['receipts'] ?? 0),
            ],
            'destinations' => $destinations,
        ];
    }

    /**
     * @return array{
     *     key: string,
     *     destination: string,
     *     totals: array<string, mixed>,
     *     receipts: list<array<string, mixed>>,
     *     products: list<array<string, mixed>>
     * }
     */
    public function detail(
        string $destinationKey,
        CarbonInterface $from,
        CarbonInterface $to,
        ?int $warehouseId = null,
    ): array {
        $units = $this->shippedUnits($from, $to, $warehouseId)
            ->filter(fn (CartonUnit $unit) => $this->destinationKey($unit->outboundReceipt?->destination) === $destinationKey)
            ->values();

        $prices = $this->purchasePrices();
        $packing = $this->packingMap($units->pluck('product_code')->unique()->all());
        $descriptions = $this->descriptions($units->pluck('product_code')->unique()->all());
        $totals = $this->aggregateUnits($units, $prices, $packing, $descriptions);

        $receipts = [];
        foreach ($units->groupBy('warehouse_outbound_receipt_id') as $receiptUnits) {
            /** @var CartonUnit $first */
            $first = $receiptUnits->first();
            $receipt = $first->outboundReceipt;
            $agg = $this->aggregateUnits($receiptUnits, $prices, $packing, $descriptions);
            $receipts[] = [
                'id' => $receipt?->id,
                'receipt_number' => $receipt?->receipt_number ?? '—',
                'warehouse' => $receipt?->warehouse?->name ?? '—',
                'status' => $receipt?->status?->labelFa() ?? '—',
                'shipped_at' => $receiptUnits->max('shipped_at'),
                'cartons' => $agg['cartons'],
                'sets' => $agg['sets'],
                'purchase_value' => $agg['purchase_value'],
            ];
        }

        usort($receipts, fn (array $a, array $b) => strcmp((string) $b['shipped_at'], (string) $a['shipped_at']));

        return [
            'key' => $destinationKey,
            'destination' => $destinationKey === self::NONE_KEY ? 'بدون مقصد' : $destinationKey,
            'totals' => $totals,
            'receipts' => $receipts,
            'products' => $totals['products'],
        ];
    }

    /**
     * @return Collection<int, CartonUnit>
     */
    private function shippedUnits(CarbonInterface $from, CarbonInterface $to, ?int $warehouseId): Collection
    {
        return CartonUnit::query()
            ->with(['outboundReceipt.warehouse'])
            ->where('status', CartonUnitStatus::Shipped)
            ->whereNotNull('warehouse_outbound_receipt_id')
            ->whereBetween('shipped_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ])
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->orderBy('shipped_at')
            ->get();
    }

    /**
     * @param  Collection<int, CartonUnit>  $units
     * @param  array<string, float>  $prices
     * @param  array<string, WarehousePackingType>  $packing
     * @param  array<string, string>  $descriptions
     * @return array{receipts: int, cartons: int, sets: int, purchase_value: float, unpriced_sets: int, incomplete_pairs: int, last_shipped_at: mixed, products: list<array<string, mixed>>}
     */
    private function aggregateUnits(Collection $units, array $prices, array $packing, array $descriptions): array
    {
        $products = [];
        $sets = 0;
        $value = 0.0;
        $unpriced = 0;
        $incomplete = 0;

        foreach ($units->groupBy('product_code') as $code => $productUnits) {
            $roles = [
                'single' => $productUnits->where('half_role', CartonHalfRole::Single)->count(),
                'small' => $productUnits->where('half_role', CartonHalfRole::Small)->count(),
                'large' => $productUnits->where('half_role', CartonHalfRole::Large)->count(),
                'part1' => $productUnits->where('half_role', CartonHalfRole::Part1)->count(),
                'part2' => $productUnits->where('half_role', CartonHalfRole::Part2)->count(),
                'part3' => $productUnits->where('half_role', CartonHalfRole::Part3)->count(),
            ];
            $type = $packing[$code] ?? null;
            $isThree = $type === WarehousePackingType::ThreeCarton
                || ($type === null && ($roles['part1'] + $roles['part2'] + $roles['part3']) > 0);
            $isTwo = ! $isThree && (
                $type === WarehousePackingType::TwoCarton
                || ($type === null && ($roles['small'] + $roles['large']) > 0 && $roles['single'] === 0)
            );

            if ($isThree) {
                $productSets = min($roles['part1'], $roles['part2'], $roles['part3']);
                $pairGap = max(
                    abs($roles['part1'] - $roles['part2']),
                    abs($roles['part2'] - $roles['part3']),
                    abs($roles['part1'] - $roles['part3']),
                );
            } elseif ($isTwo) {
                $productSets = min($roles['small'], $roles['large']);
                $pairGap = abs($roles['small'] - $roles['large']);
            } else {
                $productSets = $roles['single'];
                $pairGap = 0;
            }

            $price = $prices[$code] ?? null;
            $lineValue = $price !== null ? $price * $productSets : 0.0;
            if ($price === null) {
                $unpriced += $productSets;
            }

            $sets += $productSets;
            $value += $lineValue;
            $incomplete += $pairGap;

            $products[] = [
                'product_code' => (string) $code,
                'description' => $descriptions[$code] ?? null,
                'cartons' => $productUnits->count(),
                'sets' => $productSets,
                'small' => $roles['small'],
                'large' => $roles['large'],
                'single' => $roles['single'],
                'incomplete_pairs' => $pairGap,
                'purchase_price' => $price,
                'purchase_value' => $lineValue,
            ];
        }

        usort($products, fn (array $a, array $b) => $b['purchase_value'] <=> $a['purchase_value'] ?: $b['sets'] <=> $a['sets']);

        return [
            'receipts' => $units->pluck('warehouse_outbound_receipt_id')->unique()->count(),
            'cartons' => $units->count(),
            'sets' => $sets,
            'purchase_value' => $value,
            'unpriced_sets' => $unpriced,
            'incomplete_pairs' => $incomplete,
            'last_shipped_at' => $units->max('shipped_at'),
            'products' => $products,
        ];
    }

    private function destinationKey(?string $destination): string
    {
        $value = trim((string) $destination);

        return $value === '' ? self::NONE_KEY : $value;
    }

    /**
     * @return array<string, float>
     */
    private function purchasePrices(): array
    {
        $snapshot = InventorySnapshot::latestConfirmed();
        if ($snapshot === null) {
            return [];
        }

        return $snapshot->items()
            ->whereNotNull('purchase_price')
            ->pluck('purchase_price', 'product_code')
            ->map(fn ($price) => (float) $price)
            ->all();
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, WarehousePackingType>
     */
    private function packingMap(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        return CatalogProductPacking::query()
            ->whereIn('product_code', $codes)
            ->get()
            ->mapWithKeys(fn (CatalogProductPacking $row) => [$row->product_code => $row->packing_type])
            ->all();
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, string>
     */
    private function descriptions(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        return CatalogProduct::query()
            ->whereIn('product_code', $codes)
            ->pluck('description', 'product_code')
            ->all();
    }
}
