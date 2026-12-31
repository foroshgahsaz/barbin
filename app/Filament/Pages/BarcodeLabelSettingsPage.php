<?php

namespace App\Filament\Pages;

use App\Services\Warehouse\BarcodeLabelSettingsService;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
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
        $svc = app(BarcodeLabelSettingsService::class);
        $cfg = $svc->get();
        $zpl = $svc->zplOptions();

        $this->form->fill([
            'fields' => $cfg['fields'],
            'cols' => $cfg['cols'],
            'rows' => $cfg['rows'],
            'zpl' => $zpl,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('ابعاد برچسب Zebra')
                ->description('برای Zebra GK888t. تغییر ابعاد ممکن است نیاز به تنظیم layout در کد داشته باشد.')
                ->schema([
                    Forms\Components\TextInput::make('zpl.width_mm')
                        ->label('عرض (mm)')
                        ->numeric()
                        ->minValue(20)
                        ->maxValue(150)
                        ->required(),
                    Forms\Components\TextInput::make('zpl.height_mm')
                        ->label('ارتفاع (mm)')
                        ->numeric()
                        ->minValue(15)
                        ->maxValue(120)
                        ->required(),
                    Forms\Components\TextInput::make('zpl.dpi')
                        ->label('رزولوشن پرینتر (dpi)')
                        ->numeric()
                        ->minValue(150)
                        ->maxValue(600)
                        ->helperText('GK888t معمولاً 203 dpi است.')
                        ->required(),
                ])
                ->columns(3),
            Forms\Components\Section::make('حاشیه لیبل (mm)')
                ->description('فاصله محتوا از لبه برچسب روی Zebra — روی موقعیت بارکد، متن و QR اعمال می‌شود.')
                ->schema([
                    Forms\Components\TextInput::make('zpl.margin_top_mm')
                        ->label('از بالا')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(25)
                        ->required(),
                    Forms\Components\TextInput::make('zpl.margin_bottom_mm')
                        ->label('از پایین')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(25)
                        ->required(),
                    Forms\Components\TextInput::make('zpl.margin_left_mm')
                        ->label('از چپ')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(25)
                        ->required(),
                    Forms\Components\TextInput::make('zpl.margin_right_mm')
                        ->label('از راست')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(25)
                        ->required(),
                ])
                ->columns(4),
            Forms\Components\Section::make('متن ثابت روی لیبل')
                ->schema([
                    Forms\Components\TextInput::make('zpl.quality_line')
                        ->label('خط کیفیت (لاتین)')
                        ->maxLength(64)
                        ->required(),
                    Forms\Components\Textarea::make('zpl.warranty_line_fa')
                        ->label('متن گارانتی (فارسی)')
                        ->maxLength(200)
                        ->rows(2)
                        ->required(),
                ]),
            Forms\Components\Section::make('فونت فارسی (ZPL و رندر تصویری)')
                ->schema([
                    Forms\Components\Select::make('zpl.persian_raster_font')
                        ->label('فونت پیش‌فرض')
                        ->options([
                            'dejavu' => 'DejaVu Sans (پیشنهاد — اتصال حروف با ar-php)',
                            'peyda' => 'Peyda (فایل public/fonts/PeydaWeb-Regular.ttf)',
                        ])
                        ->required()
                        ->native(false),
                    Forms\Components\TextInput::make('zpl.persian_font_path')
                        ->label('مسیر اختیاری فونت TTF')
                        ->maxLength(512)
                        ->placeholder('/var/www/html/public/fonts/MyFont.ttf')
                        ->helperText('اگر پر شود، این فایل به‌جای انتخاب بالا استفاده می‌شود (مسیر کامل روی سرور).'),
                    Forms\Components\TextInput::make('zpl.description_font_size')
                        ->label('اندازه فونت عنوان محصول')
                        ->numeric()
                        ->minValue(18)
                        ->maxValue(48)
                        ->required()
                        ->helperText('پیکسل روی لیبل Zebra. پیش‌فرض ۳۲. عدد بزرگ‌تر عنوان را درشت‌تر می‌کند.'),
                    Forms\Components\TextInput::make('zpl.warranty_font_size')
                        ->label('اندازه فونت متن گارانتی')
                        ->numeric()
                        ->minValue(16)
                        ->maxValue(40)
                        ->required()
                        ->helperText('پیکسل روی لیبل Zebra. پیش‌فرض ۲۸. متن «فعال‌سازی گارانتی» با این اندازه چاپ می‌شود.'),
                ])
                ->columns(2),
            Forms\Components\Section::make('پارامترهای ZPL (بارکد و چاپ)')
                ->schema([
                    Forms\Components\TextInput::make('zpl.darkness')
                        ->label('تیرگی (^MD)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(30)
                        ->helperText('۰ = استفاده از تیرگی پیش‌فرض پرینتر؛ ۱ تا ۳۰ ارسال ^MD به دستگاه.'),
                    Forms\Components\TextInput::make('zpl.barcode_module')
                        ->label('ضخامت ماژول بارکد (^BY)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(10)
                        ->required(),
                    Forms\Components\TextInput::make('zpl.barcode_height_dots')
                        ->label('ارتفاع بارکد (dot)')
                        ->numeric()
                        ->minValue(40)
                        ->maxValue(400)
                        ->required(),
                    Forms\Components\TextInput::make('zpl.qr_mag')
                        ->label('بزرگنمایی QR')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(10)
                        ->helperText('۱ = کوچک‌ترین، ۱۰ = بزرگ‌ترین.')
                        ->required(),
                    Forms\Components\Toggle::make('zpl.print_quantity_one')
                        ->label('^PQ1 — فقط یک لیبل در هر دستور چاپ')
                        ->helperText('برای جلوگیری از چندبرگی شدن ناخواسته روی برخی پرینترها.'),
                ])
                ->columns(2),
            Forms\Components\Section::make('فیلدهای چاپ')
                ->schema([
                    Forms\Components\Toggle::make('fields.show_half_role')
                        ->label('شماره کارتن (فقط دو/سه‌کارتنی)')
                        ->helperText('کنار خط کیفیت (H.T - GRADE A). تک‌کارتن چیزی چاپ نمی‌شود.'),
                    Forms\Components\Toggle::make('fields.show_product_code')->label('کد کالا'),
                    Forms\Components\Toggle::make('fields.show_description')->label('شرح'),
                    Forms\Components\Toggle::make('fields.show_warehouse')->label('انبار'),
                    Forms\Components\Toggle::make('fields.show_received_at')->label('تاریخ ورود'),
                    Forms\Components\Toggle::make('fields.show_receipt_number')->label('شماره حواله'),
                    Forms\Components\Toggle::make('fields.show_serial')->label('سریال زیر بارکد'),
                ])
                ->columns(2),
            Forms\Components\Section::make('چیدمان PDF روی A4')
                ->schema([
                    Forms\Components\TextInput::make('cols')
                        ->label('ستون')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(5)
                        ->helperText('پیشنهاد: ۲ ستون × ۵ ردیف = ۱۰ برچسب در هر صفحه A4'),
                    Forms\Components\TextInput::make('rows')
                        ->label('ردیف')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12),
                ])
                ->columns(2),
            Forms\Components\Section::make('چاپ Zebra (QZ Tray)')
                ->schema([
                    Forms\Components\TextInput::make('fields.zpl_printer_name')
                        ->label('نام پرینتر در QZ Tray')
                        ->maxLength(120)
                        ->placeholder('ZDesigner GK888t')
                        ->helperText('دقیقاً مثل نام در ویندوز. از دکمه «لیست پرینترهای QZ» کپی کنید. خالی = پیش‌فرض ویندوز.'),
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
            $state['zpl'] ?? [],
        );
        Notification::make()->title('ذخیره شد')->success()->send();
    }
}
