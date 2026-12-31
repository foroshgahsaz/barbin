<?php

namespace App\Filament\Pages;

use App\Models\Warehouse;
use App\Services\Warehouse\OutboundDestinationReportService;
use App\Support\JalaliDate;
use Filament\Actions\Action;
use App\Filament\Forms\Components\ShamsiDatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Morilog\Jalali\Jalalian;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WarehouseOutboundDestinationsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static string $view = 'filament.pages.warehouse-outbound-destinations';

    protected static ?string $navigationLabel = 'مقاصد خروج';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 9;

    protected static ?string $title = 'مقاصد خروج';

    protected static ?string $slug = 'warehouse-outbound-destinations';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<string, mixed> */
    public array $report = [];

    /** @var array<string, mixed>|null */
    public ?array $detail = null;

    public ?string $selectedKey = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && (
            $user->can('warehouse.outbound')
            || $user->can('reports.warehouse_ops')
            || $user->can('reports.readonly_exec')
        );
    }

    public function mount(): void
    {
        $this->form->fill([
            'from' => $this->jalaliMonthStart()->toDateString(),
            'to' => now()->toDateString(),
            'warehouse_id' => null,
            'search' => null,
        ]);
        $this->runReport();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                ShamsiDatePicker::make('from')
                    ->label('از تاریخ')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn () => $this->runReport()),
                ShamsiDatePicker::make('to')
                    ->label('تا تاریخ')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn () => $this->runReport()),
                Select::make('warehouse_id')
                    ->label('انبار مبدأ')
                    ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->placeholder('همه انبارها')
                    ->live()
                    ->afterStateUpdated(fn () => $this->runReport()),
                TextInput::make('search')
                    ->label('جستجوی مقصد')
                    ->placeholder('چند حرف از نام مقصد')
                    ->live(debounce: 400)
                    ->afterStateUpdated(fn () => $this->runReport()),
            ])
            ->columns(4)
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('خروجی CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    public function setRange(string $preset): void
    {
        $today = now()->startOfDay();
        [$from, $to] = match ($preset) {
            'today' => [$today, $today],
            'week' => [$today->copy()->subDays(6), $today],
            'prev_month' => $this->previousJalaliMonth(),
            default => [$this->jalaliMonthStart(), $today],
        };

        $this->form->fill([
            ...($this->data ?? []),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
        $this->selectedKey = null;
        $this->detail = null;
        $this->runReport();
    }

    public function openDestination(string $key): void
    {
        $this->selectedKey = $key;
        $this->loadDetail();
    }

    public function clearDestination(): void
    {
        $this->selectedKey = null;
        $this->detail = null;
    }

    public function runReport(): void
    {
        [$from, $to, $warehouseId, $search] = $this->filters();
        $this->report = app(OutboundDestinationReportService::class)->summarize($from, $to, $warehouseId, $search);

        if ($this->selectedKey !== null) {
            $this->loadDetail();
        }
    }

    public function rangeLabel(): string
    {
        [$from, $to] = $this->filters();

        return JalaliDate::format($from, 'Y/m/d').' تا '.JalaliDate::format($to, 'Y/m/d');
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = 'outbound-destinations-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            if ($this->detail !== null) {
                fputcsv($out, ['مقصد', $this->detail['destination']]);
                fputcsv($out, ['بازه', $this->rangeLabel()]);
                fputcsv($out, []);
                fputcsv($out, ['شماره حواله', 'انبار', 'وضعیت', 'کارتن', 'ست', 'ارزش خرید', 'آخرین خروج']);
                foreach ($this->detail['receipts'] as $receipt) {
                    fputcsv($out, [
                        $receipt['receipt_number'],
                        $receipt['warehouse'],
                        $receipt['status'],
                        $receipt['cartons'],
                        $receipt['sets'],
                        $receipt['purchase_value'],
                        JalaliDate::format($receipt['shipped_at'] ?? null, 'Y/m/d H:i'),
                    ]);
                }
                fputcsv($out, []);
                fputcsv($out, ['کد کالا', 'شرح', 'کارتن', 'ست', 'قیمت خرید', 'ارزش خرید']);
                foreach ($this->detail['products'] as $product) {
                    fputcsv($out, [
                        $product['product_code'],
                        $product['description'],
                        $product['cartons'],
                        $product['sets'],
                        $product['purchase_price'],
                        $product['purchase_value'],
                    ]);
                }
            } else {
                fputcsv($out, ['بازه', $this->rangeLabel()]);
                fputcsv($out, ['مقصد', 'حواله', 'کارتن', 'ست', 'ارزش خرید', 'ست بدون قیمت', 'آخرین خروج']);
                foreach ($this->report['destinations'] ?? [] as $row) {
                    fputcsv($out, [
                        $row['destination'],
                        $row['receipts'],
                        $row['cartons'],
                        $row['sets'],
                        $row['purchase_value'],
                        $row['unpriced_sets'],
                        JalaliDate::format($row['last_shipped_at'] ?? null, 'Y/m/d H:i'),
                    ]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function loadDetail(): void
    {
        if ($this->selectedKey === null) {
            $this->detail = null;

            return;
        }

        [$from, $to, $warehouseId] = $this->filters();
        $this->detail = app(OutboundDestinationReportService::class)->detail(
            $this->selectedKey,
            $from,
            $to,
            $warehouseId,
        );
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: ?int, 3: ?string}
     */
    private function filters(): array
    {
        $state = $this->form->getState();
        $from = Carbon::parse($state['from'] ?? now())->startOfDay();
        $to = Carbon::parse($state['to'] ?? now())->endOfDay();
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $warehouseId = filled($state['warehouse_id'] ?? null) ? (int) $state['warehouse_id'] : null;
        $search = filled($state['search'] ?? null) ? (string) $state['search'] : null;

        return [$from, $to, $warehouseId, $search];
    }

    private function jalaliMonthStart(): Carbon
    {
        $jalali = Jalalian::now();

        return Carbon::parse(
            Jalalian::fromFormat('Y/m/d', $jalali->format('Y/m').'/01')->toCarbon()
        )->startOfDay();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function previousJalaliMonth(): array
    {
        $start = Jalalian::fromCarbon($this->jalaliMonthStart())->subMonths(1);
        $from = Carbon::parse($start->toCarbon())->startOfDay();
        $to = Carbon::parse(
            Jalalian::fromFormat('Y/m/d', $start->format('Y/m').'/01')->addMonths(1)->toCarbon()
        )->subDay()->endOfDay();

        return [$from, $to];
    }
}
