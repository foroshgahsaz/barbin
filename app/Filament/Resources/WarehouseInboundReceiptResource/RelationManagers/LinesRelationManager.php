<?php

namespace App\Filament\Resources\WarehouseInboundReceiptResource\RelationManagers;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
use App\Models\CatalogProduct;
use App\Models\CatalogProductPacking;
use App\Services\Warehouse\CartonLabelPrintService;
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
                Tables\Columns\TextColumn::make('small_done')
                    ->label('کوچک')
                    ->getStateUsing(fn ($record) => $record->cartonUnits()->where('half_role', CartonHalfRole::Small)->count().' / '.$record->quantity),
                Tables\Columns\TextColumn::make('large_done')
                    ->label('بزرگ')
                    ->getStateUsing(fn ($record) => $record->cartonUnits()->where('half_role', CartonHalfRole::Large)->count().' / '.$record->quantity),
                Tables\Columns\TextColumn::make('single_done')
                    ->label('تک')
                    ->getStateUsing(fn ($record) => $record->cartonUnits()->where('half_role', CartonHalfRole::Single)->count().' / '.$record->quantity)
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
                    ->label('تولید سریال')
                    ->icon('heroicon-o-cube')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalDescription('سریال‌ها در سیستم ثبت می‌شوند؛ بعداً می‌توانید PDF چاپ کنید یا فقط از لیست سریال‌ها استفاده کنید.')
                    ->action(function ($record): void {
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
                Tables\Actions\Action::make('print_small')
                    ->label('چاپ کوچک')
                    ->action(fn ($record) => $this->print($record, CartonHalfRole::Small)),
                Tables\Actions\Action::make('print_large')
                    ->label('چاپ بزرگ')
                    ->action(fn ($record) => $this->print($record, CartonHalfRole::Large)),
                Tables\Actions\Action::make('print_single')
                    ->label('چاپ تک')
                    ->action(fn ($record) => $this->print($record, CartonHalfRole::Single)),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    private function print($record, CartonHalfRole $role): void
    {
        try {
            $service = app(CartonLabelPrintService::class);
            $service->reconcileInboundLineSerialCounts($record);
            $result = $service->printForInboundLine(
                $record,
                auth()->user(),
                $role,
                (int) $record->quantity,
            );
            $url = route('warehouse.labels.pdf', ['token' => encrypt($result['relative'])]);
            $this->js("window.open('{$url}', '_blank')");
            Notification::make()->title('PDF چاپ')->body("تعداد: {$result['count']}")->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }
}