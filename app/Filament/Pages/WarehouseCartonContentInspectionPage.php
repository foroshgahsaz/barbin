<?php

namespace App\Filament\Pages;

use App\Enums\CartonContentInspectionType;
use App\Services\Warehouse\CartonContentInspectionService;
use App\Services\Warehouse\CartonLabelPrintService;
use App\Services\Warehouse\CartonScanLookupService;
use App\Services\Warehouse\ProductCartonContentDefinitionService;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class WarehouseCartonContentInspectionPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string $view = 'filament.pages.warehouse-carton-content-inspection';

    protected static ?string $navigationLabel = 'کنترل محتوای کارتن';

    protected static ?string $title = 'کنترل محتوا / جایگزینی برچسب';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 5;

    public ?array $data = [];

    public ?array $cartonPreview = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('warehouse.content_inspect') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'serial' => '',
            'inspection_type' => CartonContentInspectionType::InboundRecheck->value,
            'replace_label' => true,
            'component_scan' => '',
            'notes' => '',
            'lines' => [],
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('serial')
                    ->label('سریال کارتن')
                    ->required()
                    ->live(debounce: 400)
                    ->afterStateUpdated(fn () => $this->loadCartonBom()),
                Select::make('inspection_type')
                    ->label('نوع کنترل')
                    ->options(collect(CartonContentInspectionType::cases())->mapWithKeys(
                        fn (CartonContentInspectionType $t) => [$t->value => $t->labelFa()],
                    ))
                    ->required(),
                TextInput::make('component_scan')
                    ->label('اسکن بارکد قلم (اختیاری)')
                    ->helperText('اگر برای قلم بارکد تعریف کرده‌اید، اینجا اسکن کنید تا «موجود در کارتن» یکی زیاد شود.'),
                Repeater::make('lines')
                    ->label('اقلام')
                    ->schema([
                        TextInput::make('component_name')->label('قلم')->disabled(),
                        TextInput::make('expected_quantity')->label('باید باشد')->disabled()->numeric(),
                        TextInput::make('actual_quantity')->label('موجود در کارتن')->numeric()->minValue(0)->required(),
                        TextInput::make('removed_quantity')->label('برداشته شده')->numeric()->minValue(0)->default(0),
                    ])
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->columnSpanFull(),
                Toggle::make('replace_label')
                    ->label('برچسب جدید صادر شود (جایگزینی سریال)')
                    ->helperText('برای ورود مجدد معمولاً فعال باشد؛ برای کنترل موردی بدون چاپ، خاموش کنید.')
                    ->default(true),
                Textarea::make('notes')->label('یادداشت')->rows(2)->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function loadCartonBom(): void
    {
        $this->cartonPreview = null;
        $serial = trim((string) ($this->data['serial'] ?? ''));
        if ($serial === '') {
            $this->data['lines'] = [];
            return;
        }

        try {
            $this->cartonPreview = app(CartonScanLookupService::class)->bySerial($serial);
            $unit = \App\Models\CartonUnit::query()->where('serial', $serial)->firstOrFail();
            $definition = app(ProductCartonContentDefinitionService::class)
                ->requireDefined($unit->product_code, $unit->half_role);

            $this->data['lines'] = $definition->lines->map(fn ($line) => [
                'component_name' => $line->component_name,
                'expected_quantity' => $line->quantity,
                'actual_quantity' => $line->quantity,
                'removed_quantity' => 0,
            ])->all();
        } catch (\Throwable $e) {
            Notification::make()->title('بارگذاری نشد')->body($e->getMessage())->warning()->send();
            $this->data['lines'] = [];
        }
    }

    public function submitInspection(): void
    {
        $data = $this->form->getState();

        try {
            $result = app(CartonContentInspectionService::class)->inspectAndOptionalRelabel(
                (string) $data['serial'],
                CartonContentInspectionType::from((string) $data['inspection_type']),
                $data['lines'] ?? [],
                auth()->user(),
                (bool) ($data['replace_label'] ?? false),
                filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
                filled($data['component_scan'] ?? null) ? (string) $data['component_scan'] : null,
            );

            $body = 'نتیجه: '.$result['result']->labelFa();
            if ($result['replacement'] !== null) {
                $body .= ' — سریال جدید: '.$result['replacement']->serial;
                if ($data['replace_label'] ?? false) {
                    $pdf = app(CartonLabelPrintService::class)->printForCartonUnit($result['replacement'], auth()->user());
                    $url = route('warehouse.labels.pdf', ['token' => encrypt($pdf['relative'])]);
                    $this->js("window.open('{$url}', '_blank')");
                }
            }

            Notification::make()->title('ثبت شد')->body($body)->success()->send();

            $this->form->fill([
                'serial' => $result['replacement']?->serial ?? '',
                'inspection_type' => $data['inspection_type'],
                'replace_label' => $data['replace_label'],
                'component_scan' => '',
                'notes' => '',
                'lines' => [],
            ]);
            $this->cartonPreview = null;
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }
}