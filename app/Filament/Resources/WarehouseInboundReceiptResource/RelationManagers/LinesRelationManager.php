<?php

namespace App\Filament\Resources\WarehouseInboundReceiptResource\RelationManagers;

use App\Filament\Concerns\DispatchesBarbinZebraPrint;
use App\Filament\Concerns\ShowsBarbinFullscreenAlert;
use App\Filament\Support\BarbinBulkActions;
use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
use App\Models\CatalogProduct;
use App\Models\CatalogProductPacking;
use App\Models\WarehouseInboundLine;
use App\Services\Warehouse\CartonLabelPrintService;
use App\Support\Warehouse\InboundLineLabelStatus;
use App\Support\Warehouse\PackingHalfRoles;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\On;

class LinesRelationManager extends RelationManager
{
    use DispatchesBarbinZebraPrint;
    use ShowsBarbinFullscreenAlert;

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
                Tables\Columns\TextColumn::make('product_code')->label('کد')->searchable(),
                Tables\Columns\TextColumn::make('description')->label('شرح')->wrap()->searchable(),
                Tables\Columns\TextColumn::make('label_summary')
                    ->label('وضعیت لیبل')
                    ->badge()
                    ->getStateUsing(fn (WarehouseInboundLine $record): string => InboundLineLabelStatus::summaryFa($record))
                    ->color(fn (WarehouseInboundLine $record): string => match (true) {
                        InboundLineLabelStatus::summaryFa($record) === 'چاپ کامل' => 'success',
                        str_starts_with(InboundLineLabelStatus::summaryFa($record), 'چاپ ') => 'warning',
                        str_starts_with(InboundLineLabelStatus::summaryFa($record), 'سریال') => 'danger',
                        default => 'info',
                    }),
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
                        $perSet = PackingHalfRoles::cartonsPerSet(
                            $packing?->packing_type ?? WarehousePackingType::Single,
                        );
                        $total = $sets * $perSet;

                        return $record->cartonUnits()->count().' / '.$total;
                    }),
            ])
            ->filters([
                Tables\Filters\Filter::make('no_serial')
                    ->label('بدون هیچ سریال')
                    ->toggle()
                    ->query(fn ($query) => $query->whereDoesntHave('cartonUnits')),
                Tables\Filters\Filter::make('has_unprinted')
                    ->label('دارای برچسب چاپ‌نشده')
                    ->toggle()
                    ->query(fn ($query) => $query->whereHas(
                        'cartonUnits',
                        fn ($units) => $units->whereNull('label_printed_at'),
                    )),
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
                Tables\Actions\Action::make('zebra_print_all_barcode')
                    ->label('ادامه چاپ Zebra')
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->visible(fn (WarehouseInboundLine $record): bool => InboundLineLabelStatus::allSerialsComplete($record)
                        && InboundLineLabelStatus::hasUnprintedLabels($record))
                    ->action(fn (WarehouseInboundLine $record) => $this->zebraPrintAllLineLabels($record->id)),
                Tables\Actions\Action::make('zebra_reprint_all_barcode')
                    ->label(fn (WarehouseInboundLine $record): string => InboundLineLabelStatus::hasUnprintedLabels($record)
                        ? 'چاپ مجدد همه'
                        : 'چاپ Zebra (مجدد)')
                    ->icon('heroicon-o-arrow-path')
                    ->color(fn (WarehouseInboundLine $record): string => InboundLineLabelStatus::hasUnprintedLabels($record) ? 'gray' : 'primary')
                    ->requiresConfirmation()
                    ->modalHeading('چاپ مجدد همه برچسب‌ها')
                    ->modalDescription('همه سریال‌های این ردیف دوباره به پرینتر ارسال می‌شوند (حتی اگر قبلاً چاپ شده باشند).')
                    ->visible(fn (WarehouseInboundLine $record): bool => InboundLineLabelStatus::allSerialsComplete($record)
                        && InboundLineLabelStatus::totals($record)['printed'] > 0)
                    ->action(fn (WarehouseInboundLine $record) => $this->zebraPrintAllLineLabels($record->id, reprintAll: true)),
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
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_generate_serials')
                        ->label('تولید سریال برای انتخاب‌شده‌ها')
                        ->icon('heroicon-o-qr-code')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('تولید سریال بارکد')
                        ->modalDescription('برای هر ردیف انتخاب‌شده، به‌اندازه تعداد ست در حواله سریال (کارتن) ساخته می‌شود. تعریف بسته‌بندی و فهرست اقلام کارتن باید کامل باشد.')
                        ->action(function (Collection $records): void {
                            $lines = $this->filterLinesOnReceipt($records);
                            $result = app(CartonLabelPrintService::class)->generateSerialsForInboundLines(
                                $lines,
                                auth()->user(),
                            );

                            $body = "سریال جدید: {$result['created']}";
                            if ($result['errors'] !== []) {
                                $body .= "\n".implode("\n", array_slice($result['errors'], 0, 8));
                            }

                            Notification::make()
                                ->title('تولید سریال')
                                ->body($body)
                                ->{$result['errors'] === [] ? 'success' : 'warning'}()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('bulk_zebra_print')
                        ->label('چاپ Zebra — انتخاب‌شده‌ها')
                        ->icon('heroicon-o-printer')
                        ->color('primary')
                        ->requiresConfirmation()
                        ->modalHeading('چاپ دسته‌ای Zebra')
                        ->modalDescription('اگر سریال نباشد، خودکار تولید می‌شود. فقط برچسب‌های چاپ‌نشده ارسال می‌شوند (ادامه چاپ).')
                        ->action(function (Collection $records): void {
                            $lines = $this->filterLinesOnReceipt($records);
                            try {
                                $result = app(CartonLabelPrintService::class)->prepareZplJobForInboundLines(
                                    $lines,
                                    auth()->user(),
                                    ensureSerials: true,
                                    unprintedOnly: true,
                                );
                                $this->dispatchBarbinZebraPrintJob($result, 'چاپ Zebra دسته‌ای');
                            } catch (\Throwable $e) {
                                $this->notifyZebraJobFailure($e);
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('bulk_zebra_reprint')
                        ->label('چاپ مجدد Zebra — انتخاب‌شده‌ها')
                        ->icon('heroicon-o-arrow-path')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading('چاپ مجدد دسته‌ای')
                        ->modalDescription('همه برچسب‌های ردیف‌های انتخاب‌شده (حتی قبلاً چاپ‌شده) دوباره ارسال می‌شوند.')
                        ->action(function (Collection $records): void {
                            $lines = $this->filterLinesOnReceipt($records);
                            try {
                                $result = app(CartonLabelPrintService::class)->prepareZplJobForInboundLines(
                                    $lines,
                                    auth()->user(),
                                    ensureSerials: false,
                                    unprintedOnly: false,
                                );
                                $this->dispatchBarbinZebraPrintJob($result, 'چاپ مجدد دسته‌ای');
                            } catch (\Throwable $e) {
                                Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('bulk_clear_print_status')
                        ->label('پاک کردن وضعیت چاپ (انتخاب‌شده)')
                        ->icon('heroicon-o-backspace')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('پاک کردن «چاپ شده» در سیستم')
                        ->modalDescription('فقط پرچم سیستم پاک می‌شود؛ سریال‌ها می‌مانند. بعد می‌توانید «ادامه چاپ» بزنید. وقتی قبلاً چاپ در QZ قطع شده ولی همه «چاپ شده» مانده‌اند.')
                        ->visible(fn (): bool => auth()->user()?->can('warehouse.labels') ?? false)
                        ->action(function (Collection $records): void {
                            $lines = $this->filterLinesOnReceipt($records);
                            $n = app(CartonLabelPrintService::class)->clearLabelPrintedForInboundLines($lines);
                            Notification::make()
                                ->title('وضعیت چاپ پاک شد')
                                ->body("{$n} برچسب دوباره «چاپ‌نشده» شدند.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
                ...BarbinBulkActions::deleteSelected(),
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

    public function zebraPrintLineHalfLabels(int $lineId, string $roleValue, bool $reprintAll = false): void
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
                unprintedOnly: ! $reprintAll,
            );
            $title = $reprintAll ? 'چاپ مجدد Zebra' : 'ادامه چاپ Zebra';
            $this->dispatchBarbinZebraPrintJob($result, $title);
        } catch (\Throwable $e) {
            $this->notifyZebraJobFailure($e);
        }
    }

    public function zebraPrintAllLineLabels(int $lineId, bool $reprintAll = false): void
    {
        $line = $this->resolveOwnerLine($lineId);

        try {
            $result = app(CartonLabelPrintService::class)->prepareZplJobForInboundLineCombined(
                $line,
                auth()->user(),
                unprintedOnly: ! $reprintAll,
            );
            $title = $reprintAll ? 'چاپ مجدد همه' : 'ادامه چاپ Zebra';
            $this->dispatchBarbinZebraPrintJob($result, $title);
        } catch (\Throwable $e) {
            $this->notifyZebraJobFailure($e);
        }
    }

    private function notifyZebraJobFailure(\Throwable $e): void
    {
        if ($e instanceof \InvalidArgumentException
            && str_contains($e->getMessage(), 'برچسب چاپ‌نشده‌ای نیست')) {
            $this->showBarbinFullscreenAlert(
                'خطا',
                "برچسب چاپ‌نشده‌ای نیست (همه ثبت شده‌اند).\n\n"
                ."برای چاپ دوباره از «چاپ مجدد» یا «چاپ مجدد Zebra — انتخاب‌شده‌ها» استفاده کنید.\n"
                ."اگر واقعاً چاپ نشده، «پاک کردن وضعیت چاپ» را بزنید و بعد «ادامه چاپ».",
            );

            return;
        }

        $this->showBarbinFullscreenAlert('خطا', $e->getMessage());
    }

    /**
     * @param  Collection<int, WarehouseInboundLine>  $records
     * @return list<WarehouseInboundLine>
     */
    private function filterLinesOnReceipt(Collection $records): array
    {
        $receiptId = (int) $this->getOwnerRecord()->getKey();

        return $records
            ->filter(fn (WarehouseInboundLine $line): bool => (int) $line->warehouse_inbound_receipt_id === $receiptId)
            ->values()
            ->all();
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

    private function resolveOwnerLine(int $lineId): WarehouseInboundLine
    {
        $line = WarehouseInboundLine::query()->findOrFail($lineId);
        if ((int) $line->warehouse_inbound_receipt_id !== (int) $this->getOwnerRecord()->getKey()) {
            abort(403);
        }

        return $line;
    }
}
