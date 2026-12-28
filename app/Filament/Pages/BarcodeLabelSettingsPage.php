<?php

namespace App\Filament\Pages;

use App\Services\Warehouse\BarcodeLabelSettingsService;
use App\Services\Warehouse\CartonLabelZplGenerator;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class BarcodeLabelSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $view = 'filament.pages.barcode-label-settings';

    protected static ?string $navigationLabel = 'تنظیمات برچسب';

    protected static ?string $title = 'تنظیمات چاپ برچسب بارکد';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 11;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('warehouse.settings') ?? false;
    }

    public function mount(): void
    {
        $cfg = app(BarcodeLabelSettingsService::class)->get();
        $this->form->fill([
            'fields' => $cfg['fields'],
            'cols' => $cfg['cols'],
            'rows' => $cfg['rows'],
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('فیلدهای چاپ')
                ->schema([
                    Forms\Components\Toggle::make('fields.show_half_role')->label('نوع کارتن (۳۱/۷۹)'),
                    Forms\Components\Toggle::make('fields.show_product_code')->label('کد کالا'),
                    Forms\Components\Toggle::make('fields.show_description')->label('شرح'),
                    Forms\Components\Toggle::make('fields.show_warehouse')->label('انبار'),
                    Forms\Components\Toggle::make('fields.show_received_at')->label('تاریخ ورود'),
                    Forms\Components\Toggle::make('fields.show_receipt_number')->label('شماره حواله'),
                    Forms\Components\Toggle::make('fields.show_serial')->label('سریال زیر بارکد'),
                ]),
            Forms\Components\TextInput::make('cols')
                ->label('ستون در A4')
                ->numeric()
                ->minValue(1)
                ->maxValue(5)
                ->helperText('پیشنهاد: ۲ ستون × ۵ ردیف = ۱۰ برچسب در هر صفحه A4'),
            Forms\Components\TextInput::make('rows')->label('ردیف در A4')->numeric()->minValue(1)->maxValue(12),
            Forms\Components\Section::make('چاپ Zebra (QZ Tray)')
                ->schema([
                    Forms\Components\TextInput::make('fields.zpl_printer_name')
                        ->label('نام پرینتر در QZ Tray')
                        ->maxLength(120)
                        ->placeholder('ZDesigner GK888t')
                        ->helperText('دقیقاً مثل نام در ویندوز (حرف بزرگ/کوچک مهم است). از دکمه «لیست پرینترهای QZ» کپی کنید. خالی = پیش‌فرض ویندوز.'),
                ]),
        ])->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadZplSample')
                ->label('دانلود نمونه ZPL (Zebra GK888t)')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('warehouse.labels.zpl.sample'))
                ->openUrlInNewTab()
                ->visible(fn (): bool => auth()->user()?->can('warehouse.labels') ?? false),
            Action::make('listQzPrinters')
                ->label('لیست پرینترهای QZ')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('warehouse.labels') ?? false)
                ->action(fn () => $this->js('window.barbinZebraListPrinters()')),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();
        app(BarcodeLabelSettingsService::class)->save(
            $state['fields'] ?? [],
            (int) ($state['cols'] ?? 2),
            (int) ($state['rows'] ?? 5),
        );
        Notification::make()->title('ذخیره شد')->success()->send();
    }
}