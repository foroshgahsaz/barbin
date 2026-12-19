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

class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'ردیف‌های کالا';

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
                Tables\Columns\ViewColumn::make('small_status')
                    ->label('کوچک')
                    ->view('filament.warehouse.inbound-line-half-status')
                    ->viewData(fn (WarehouseInboundLine $record) => [
                        'record' => $record,
                        'status' => InboundLineLabelStatus::for($record, CartonHalfRole::Small),
                    ]),
                Tables\Columns\ViewColumn::make('large_status')
                    ->label('بزرگ')
                    ->view('filament.warehouse.inbound-line-half-status')
                    ->viewData(fn (WarehouseInboundLine $record) => [
                        'record' => $record,
                        'status' => InboundLineLabelStatus::for($record, CartonHalfRole::Large),
                    ]),
                Tables\Columns\ViewColumn::make('single_status')
                    ->label('تک')
                    ->view('filament.warehouse.inbound-line-half-status')
                    ->viewData(fn (WarehouseInboundLine $record) => [
                        'record' => $record,
                        'status' => InboundLineLabelStatus::for($record, CartonHalfRole::Single),
                    ])
                    ->toggleable(isToggledHiddenByDefault: true),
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
                Tables\Actions\Action::make('generate_serials')
                    ->label('تولید سریال (بدون PDF)')
                    ->icon('heroicon-o-cube')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (WarehouseInboundLine $record): bool => ! InboundLineLabelStatus::allSerialsComplete($record))
                    ->modalDescription('فقط سریال در سیستم ثبت می‌شود؛ برای چاپ از آیکون پرینتر یا دانلود کنار ستون کوچک/بزرگ استفاده کنید.')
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