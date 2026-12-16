<?php

namespace App\Filament\Pages;

use App\Services\Inventory\InventoryOutputSettings;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class InventorySettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static string $view = 'filament.pages.inventory-settings';

    protected static ?string $navigationLabel = 'موجودی';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'تنظیمات موجودی';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'sales_pdf_min_stock' => InventoryOutputSettings::pdfMinimumStock(),
            'sales_excel_min_stock' => InventoryOutputSettings::excelMinimumStock(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('حداقل موجودی در خروجی فروش')
                    ->description('کالاهایی که موجودی تأیید‌شده کمتر از این مقدار باشد در فایل مشتری نمی‌آیند. صفر یعنی غیرفعال.')
                    ->schema([
                        TextInput::make('sales_pdf_min_stock')
                            ->label('حداقل موجودی برای PDF فروش')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('مثال: ۴ — کالاهای با موجودی ۳ و کمتر در PDF کاتالوگ حذف می‌شوند.'),
                        TextInput::make('sales_excel_min_stock')
                            ->label('حداقل موجودی برای Excel فروش')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('مثال: ۲ — کالاهای با موجودی ۱ در Excel مشتری حذف می‌شوند.'),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        InventoryOutputSettings::saveFromForm($state);

        Notification::make()->title('تنظیمات موجودی ذخیره شد')->success()->send();
    }
}