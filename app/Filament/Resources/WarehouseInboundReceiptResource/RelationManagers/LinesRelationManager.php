<?php

namespace App\Filament\Resources\WarehouseInboundReceiptResource\RelationManagers;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
use App\Models\CatalogProduct;
use App\Models\CatalogProductPacking;
use App\Models\WarehouseInboundLine;
use App\Services\Warehouse\CartonLabelPrintService;
use App\Support\Warehouse\InboundLineLabelStatus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Livewire\Attributes\On;

class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'ردیف‌های کالا';

    #[On('barbin-zebra-printed')]
    public function refreshAfterZebraPrint(): void
    {
        // Livewire re-render — نمایش «چاپ شده» به‌روز می‌شود.
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('product_code')
                ->label('کد کالا')
                ->required()
                ->maxLength(64)
                ->live(onBlur: true)
                ->afterStateUpdated(function ($state, Forms\Set $set): void {
                    if (! filled($state)) {
                        return;
                    }
                    $desc = CatalogProduct::query()->where('product_code', $state)->value('description');
                    if ($desc) {
                        $set('description', $desc);
                    }
                }),
            Forms\Components\TextInput::make('description')->label('شرح')->maxLength(255),
            Forms\Components\TextInput::make('quantity')
                ->label('تعداد ست در حواله')
                ->helperText('کالای دوکارتنی: عدد ۲ یعنی ۲ کارتن کوچک + ۲ کارتن بزرگ (۴ برچسب).')
                ->numeric()
                ->minValue(1)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product_code')->label('کد'),
                Tables\Columns\TextColumn::make('description')->label('شرح')->wrap(),
                Tables\Columns\TextColumn::make('quantity')->label('تعداد ست'),
                Tables\Columns\ViewColumn::make('labels_column')
                    ->label('تولید / دانلود بارکد')
                    ->view('filament.warehouse.inbound-line-labels-column')
                    ->viewData(fn (WarehouseInboundLine $record) => [
                        'record' => $record,
                        'halves' => InboundLineLabelStatus::halvesFor($record),
                    ]),
                Tables\Columns\TextColumn::make('total_cartons')
                    ->label('جمع کارتن')
                    ->getStateUsing(function ($record) {
                        $packing = CatalogProductPacking::query()->where('product_code', $record->product_code)->first();
                        $sets = (int) $record->quantity;
                        $total = $packing?->packing_type === WarehousePackingType::TwoCarton ? $sets * 2 : $sets;

                        return $record->cartonUnits()->count().' / '.$total;
                    }),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('serials')
                    ->label('سریال‌ها')
                    ->icon('heroicon-o-qr-code')
                    ->modalHeading('سریال‌های بارکد این ردیف')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن')
                    ->modalContent(fn ($record) => view('filament.warehouse.inbound-line-serials', [
                        'units' => $record->cartonUnits()->orderBy('serial')->get(),
                    ])),
                Tables\Actions\Action::make('produce_all_barcode')
                    ->label('تولید همه بارکدها')
                    ->icon('heroicon-o-qr-code')
                    ->color('warning')
                    ->visible(fn (WarehouseInboundLine $record): bool => ! InboundLineLabelStatus::allSerialsComplete($record))
                    ->action(fn (WarehouseInboundLine $record) => $this->produceAllLineLabels($record->id)),
                Tables\Actions\Action::make('download_all_barcode')
                    ->label('دانلود همه (یک PDF)')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (WarehouseInboundLine $record): bool => InboundLineLabelStatus::allSerialsComplete($record))
                    ->action(fn (WarehouseInboundLine $record) => $this->downloadAllLineLabels($record->id)),
                Tables\Actions\Action::make('download_all_thermal_pdf')
                    ->label('PDF حرارتی همه (100×60)')
                    ->icon('heroicon-o-document')
                    ->color('info')
                    ->visible(fn (WarehouseInboundLine $record): bool => InboundLineLabelStatus::allSerialsComplete($record))
                    ->action(fn (WarehouseInboundLine $record) => $this->downloadAllThermalLineLabels($record->id)),
                Tables\Actions\Action::make('zebra_print_all_barcode')
                    ->label('چاپ Zebra (همه)')
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->visible(fn (WarehouseInboundLine $record): bool => InboundLineLabelStatus::allSerialsComplete($record))
                    ->action(fn (WarehouseInboundLine $record) => $this->zebraPrintAllLineLabels($record->id)),
                Tables\Actions\Action::make('generate_serials')
                    ->label('فقط سریال (بدون PDF)')
                    ->icon('heroicon-o-cube')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (WarehouseInboundLine $record): bool => ! InboundLineLabelStatus::allSerialsComplete($record))
                    ->modalDescription('سریال در سیستم ثبت می‌شود؛ برای PDF از ستون «تولید / دانلود بارکد» یا دکمه «تولید همه بارکدها» استفاده کنید.')
                    ->action(function (WarehouseInboundLine $record): void {
                        try {
                            $service = app(CartonLabelPrintService::class);
                            $service->reconcileInboundLineSerialCounts($record);
                            $count = $service->generateSerialsForInboundLine(
                                $record->fresh(),
                                auth()->user(),
                            );
                            $record->refresh();
                            $sets = (int) $record->quantity;
                            Notification::make()
                                ->title('سریال تولید شد')
                                ->body("جدید: {$count} — جمع کارتن: ".$record->cartonUnits()->count().' (برای دوکارتنی معمولاً '.($sets * 2).')')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public function produceLineHalfLabels(int $lineId, string $roleValue): void
    {
        $line = $this->resolveOwnerLine($lineId);
        $role = CartonHalfRole::from($roleValue);

        try {
            $service = app(CartonLabelPrintService::class);
            $result = $service->producePdfForInboundLineRole($line, auth()->user(), $role);
            $this->openLabelPdf($result, 'تولید و PDF');
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }

    public function downloadLineHalfLabels(int $lineId, string $roleValue): void
    {
        $line = $this->resolveOwnerLine($lineId);
        $role = CartonHalfRole::from($roleValue);

        try {
            $service = app(CartonLabelPrintService::class);
            $result = $service->downloadPdfForInboundLineRole($line, $role);
            $this->openLabelPdf($result, 'دانلود PDF');
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }

    public function downloadThermalLineHalfLabels(int $lineId, string $roleValue): void
    {
        $line = $this->resolveOwnerLine($lineId);
        $role = CartonHalfRole::from($roleValue);

        try {
            $service = app(CartonLabelPrintService::class);
            $result = $service->downloadThermalPdfForInboundLineRole($line, $role);
            $this->openLabelPdf($result, 'PDF حرارتی 100×60');
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }

    public function produceAllLineLabels(int $lineId): void
    {
        $line = $this->resolveOwnerLine($lineId);
        $service = app(CartonLabelPrintService::class);
        $user = auth()->user();

        try {
            $service->reconcileInboundLineSerialCounts($line);
            foreach (InboundLineLabelStatus::halvesFor($line) as $half) {
                if ($half['complete']) {
                    continue;
                }
                $service->ensureInboundLineRoleSerials(
                    $line->fresh(),
                    $user,
                    CartonHalfRole::from($half['role']),
                );
            }

            $result = $service->downloadPdfForInboundLineCombined($line->fresh());
            $this->openLabelPdf($result, 'تولید همه بارکدها');
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }

    public function downloadAllThermalLineLabels(int $lineId): void
    {
        $line = $this->resolveOwnerLine($lineId);

        try {
            $result = app(CartonLabelPrintService::class)->downloadThermalPdfForInboundLineCombined($line);
            $this->openLabelPdf($result, 'PDF حرارتی همه');
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }

    public function downloadAllLineLabels(int $lineId): void
    {
        $line = $this->resolveOwnerLine($lineId);

        try {
            $result = app(CartonLabelPrintService::class)->downloadPdfForInboundLineCombined($line);
            $this->openLabelPdf($result, 'دانلود همه PDF');
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }

    public function zebraPrintLineHalfLabels(int $lineId, string $roleValue): void
    {
        $line = $this->resolveOwnerLine($lineId);
        $role = CartonHalfRole::from($roleValue);

        try {
            $service = app(CartonLabelPrintService::class);
            $halfRow = collect(InboundLineLabelStatus::halvesFor($line))->firstWhere('role', $roleValue);
            $complete = is_array($halfRow) && ($halfRow['complete'] ?? false);

            $result = $service->prepareZplJobForInboundLineRole(
                $line,
                auth()->user(),
                $role,
                ensureSerials: ! $complete,
            );
            $this->dispatchZebraPrintJob($result, 'ارسال به Zebra');
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }

    public function zebraPrintAllLineLabels(int $lineId): void
    {
        $line = $this->resolveOwnerLine($lineId);

        try {
            $result = app(CartonLabelPrintService::class)->prepareZplJobForInboundLineCombined(
                $line,
                auth()->user(),
            );
            $this->dispatchZebraPrintJob($result, 'چاپ همه روی Zebra');
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }

    /**
     * @param  array{path: string, relative: string, count: int}  $result
     */
    private function openLabelPdf(array $result, string $title): void
    {
        $url = route('warehouse.labels.pdf', ['token' => encrypt($result['relative'])]);
        $this->js("window.open('{$url}', '_blank')");
        Notification::make()->title($title)->body("تعداد برچسب: {$result['count']}")->success()->send();
    }

    /**
     * @param  array{token: string, count: int, delivery?: string, inline_zpl?: ?string}  $result
     */
    private function dispatchZebraPrintJob(array $result, string $title): void
    {
        if (($result['delivery'] ?? '') === 'inline' && filled($result['inline_zpl'] ?? null)) {
            $payload = json_encode([
                'token' => $result['token'],
                'zpl' => $result['inline_zpl'],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $this->js('window.barbinZebraPrintInline('.$payload.')');
        } else {
            $token = $result['token'];
            $this->js("window.barbinZebraPrintFromToken('{$token}')");
        }

        Notification::make()
            ->title($title)
            ->body("تعداد برچسب: {$result['count']} — در حال ارسال به QZ Tray…")
            ->success()
            ->send();
    }

    private function resolveOwnerLine(int $lineId): WarehouseInboundLine
    {
        $line = WarehouseInboundLine::query()->findOrFail($lineId);
        if ((int) $line->warehouse_inbound_receipt_id !== (int) $this->getOwnerRecord()->getKey()) {
            abort(403);
        }

        return $line;
    }
}