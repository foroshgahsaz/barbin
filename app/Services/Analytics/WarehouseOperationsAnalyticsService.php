<?php

namespace App\Services\Analytics;

use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\WarehouseInboundReceipt;
use App\Models\WarehouseOutboundReceipt;
use App\Models\WarehouseTransferReceipt;
use App\Support\JalaliDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WarehouseOperationsAnalyticsService
{
    public function summary(): array
    {
        return [
            'inbound_total' => WarehouseInboundReceipt::query()->count(),
            'inbound_open' => WarehouseInboundReceipt::query()
                ->whereIn('status', [WarehouseReceiptStatus::Draft, WarehouseReceiptStatus::Labeling])
                ->count(),
            'outbound_total' => WarehouseOutboundReceipt::query()->count(),
            'outbound_open' => WarehouseOutboundReceipt::query()
                ->whereIn('status', [WarehouseReceiptStatus::Draft, WarehouseReceiptStatus::Labeling])
                ->count(),
            'transfer_total' => WarehouseTransferReceipt::query()->count(),
            'transfer_open' => WarehouseTransferReceipt::query()
                ->whereIn('status', [WarehouseReceiptStatus::Draft, WarehouseReceiptStatus::Labeling])
                ->count(),
            'cartons_in_stock' => CartonUnit::query()->where('status', 'in_stock')->count(),
            'cartons_shipped_90d' => CartonUnit::query()
                ->whereNotNull('shipped_at')
                ->where('shipped_at', '>=', Carbon::now()->subDays(90))
                ->count(),
        ];
    }

    /**
     * @return list<array{month: string, inbound: int, outbound: int, transfer: int}>
     */
    public function receiptVolumePerMonth(int $months = 6): array
    {
        $inbound = $this->countsPerMonth(
            WarehouseInboundReceipt::query()->getQuery()->from,
            "COALESCE(received_at, created_at)",
            $months,
        );
        $outbound = $this->countsPerMonth(
            WarehouseOutboundReceipt::query()->getQuery()->from,
            "COALESCE(shipped_at, created_at)",
            $months,
        );
        $transfer = $this->countsPerMonth(
            WarehouseTransferReceipt::query()->getQuery()->from,
            "COALESCE(transferred_at, created_at)",
            $months,
        );

        $keys = array_values(array_unique(array_merge(
            array_keys($inbound),
            array_keys($outbound),
            array_keys($transfer),
        )));
        sort($keys);

        return array_map(fn (string $ym) => [
            'month' => JalaliDate::formatGregorianYearMonth($ym),
            'inbound' => $inbound[$ym] ?? 0,
            'outbound' => $outbound[$ym] ?? 0,
            'transfer' => $transfer[$ym] ?? 0,
        ], $keys);
    }

    /**
     * @return array{labels: list<string>, counts: list<int>}
     */
    public function inboundStatusBreakdown(): array
    {
        return $this->statusBreakdown(WarehouseInboundReceipt::query());
    }

    /**
     * @return array{labels: list<string>, counts: list<int>}
     */
    public function outboundStatusBreakdown(): array
    {
        return $this->statusBreakdown(WarehouseOutboundReceipt::query());
    }

    /**
     * @return array{labels: list<string>, counts: list<int>}
     */
    public function transferStatusBreakdown(): array
    {
        return $this->statusBreakdown(WarehouseTransferReceipt::query());
    }

    /**
     * @return list<array{warehouse: string, inbound: int, outbound: int}>
     */
    public function volumeByWarehouse(int $days = 90, int $limit = 10): array
    {
        $since = Carbon::now()->subDays($days);

        $inbound = WarehouseInboundReceipt::query()
            ->where('warehouse_inbound_receipts.created_at', '>=', $since)
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_inbound_receipts.warehouse_id')
            ->selectRaw('warehouses.name as warehouse_name, COUNT(*) as c')
            ->groupBy('warehouses.name')
            ->pluck('c', 'warehouse_name');

        $outbound = WarehouseOutboundReceipt::query()
            ->where('warehouse_outbound_receipts.created_at', '>=', $since)
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_outbound_receipts.warehouse_id')
            ->selectRaw('warehouses.name as warehouse_name, COUNT(*) as c')
            ->groupBy('warehouses.name')
            ->pluck('c', 'warehouse_name');

        $names = $inbound->keys()->merge($outbound->keys())->unique()->values();

        $rows = $names->map(fn (string $name) => [
            'warehouse' => $name,
            'inbound' => (int) ($inbound[$name] ?? 0),
            'outbound' => (int) ($outbound[$name] ?? 0),
            'total' => (int) ($inbound[$name] ?? 0) + (int) ($outbound[$name] ?? 0),
        ])->sortByDesc('total')->take($limit)->values()->all();

        return array_map(fn (array $row) => [
            'warehouse' => $row['warehouse'],
            'inbound' => $row['inbound'],
            'outbound' => $row['outbound'],
        ], $rows);
    }

    /**
     * @return list<array{day: string, received: int, shipped: int}>
     */
    public function cartonFlowPerDay(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days)->startOfDay();
        $driver = DB::connection()->getDriverName();

        $dayExprReceived = $driver === 'sqlite'
            ? "strftime('%Y-%m-%d', received_at)"
            : "DATE(received_at)";
        $dayExprShipped = $driver === 'sqlite'
            ? "strftime('%Y-%m-%d', shipped_at)"
            : "DATE(shipped_at)";

        $received = CartonUnit::query()
            ->whereNotNull('received_at')
            ->where('received_at', '>=', $since)
            ->selectRaw("{$dayExprReceived} as d, COUNT(*) as c")
            ->groupBy('d')
            ->pluck('c', 'd');

        $shipped = CartonUnit::query()
            ->whereNotNull('shipped_at')
            ->where('shipped_at', '>=', $since)
            ->selectRaw("{$dayExprShipped} as d, COUNT(*) as c")
            ->groupBy('d')
            ->pluck('c', 'd');

        $keys = $received->keys()->merge($shipped->keys())->unique()->sort()->values();

        return $keys->map(function (string $day) use ($received, $shipped) {
            try {
                $label = JalaliDate::format(Carbon::parse($day), 'm/d', persianDigits: true);
            } catch (\Throwable) {
                $label = $day;
            }

            return [
                'day' => $label,
                'received' => (int) ($received[$day] ?? 0),
                'shipped' => (int) ($shipped[$day] ?? 0),
            ];
        })->all();
    }

    /**
     * @return array<string, int>
     */
    private function countsPerMonth(string $table, string $dateExpression, int $months): array
    {
        $since = Carbon::now()->subMonths($months)->startOfMonth();
        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', {$dateExpression})"
            : "DATE_FORMAT({$dateExpression}, '%Y-%m')";

        return DB::table($table)
            ->whereRaw("{$dateExpression} >= ?", [$since])
            ->selectRaw("{$monthExpr} as ym, COUNT(*) as c")
            ->groupBy('ym')
            ->orderBy('ym')
            ->pluck('c', 'ym')
            ->map(fn ($c) => (int) $c)
            ->all();
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @return array{labels: list<string>, counts: list<int>}
     */
    private function statusBreakdown($query): array
    {
        $rows = (clone $query)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $labels = [];
        $counts = [];

        foreach (WarehouseReceiptStatus::cases() as $status) {
            $count = (int) ($rows[$status->value] ?? 0);
            if ($count === 0) {
                continue;
            }
            $labels[] = $status->labelFa();
            $counts[] = $count;
        }

        return ['labels' => $labels, 'counts' => $counts];
    }
}