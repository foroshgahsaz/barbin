<?php

namespace App\Filament\Pages;

use App\Filament\Forms\BrandingFileUpload;
use App\Models\SystemSetting;
use App\Support\PdfBrandingLogos;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class BrandingSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static string $view = 'filament.pages.branding-settings';

    protected static ?string $navigationLabel = 'برندینگ و PDF';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?string $title = 'برندینگ و PDF';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public function mount(): void
    {
        $partnerPaths = PdfBrandingLogos::normalizePathList(
            SystemSetting::getValue('branding', 'partner_logos', '[]'),
        );

        $this->form->fill([
            'company_name' => SystemSetting::getValue('branding', 'company_name', config('app.name')),
            'phone' => SystemSetting::getValue('branding', 'phone', ''),
            'website' => SystemSetting::getValue('branding', 'website', ''),
            'address' => SystemSetting::getValue('branding', 'address', ''),
            'logo_path' => SystemSetting::getValue('branding', 'logo_path'),
            'partner_logos_items' => array_map(
                static fn (string $path): array => ['logo' => $path],
                $partnerPaths,
            ),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('company_name')->label('نام مجموعه')->required(),
            TextInput::make('phone')->label('تلفن'),
            TextInput::make('website')->label('وب‌سایت'),
            TextInput::make('address')->label('آدرس'),
            BrandingFileUpload::make('logo_path')
                ->label('لوگوی اصلی (جلد PDF)')
                ->directory('branding')
                ->helperText('بزرگ‌ترین لوگو بالای صفحه اول PDF'),
            Repeater::make('partner_logos_items')
                ->label('لوگوهای نمایندگی / برندها')
                ->extraAttributes([
                    'class' => 'branding-partner-logos-repeater',
                ])
                ->schema([
                    BrandingFileUpload::make('logo')
                        ->label('تصویر لوگو')
                        ->directory('branding/partners')
                        ->required(),
                ])
                ->addActionLabel('افزودن بعدی')
                ->reorderableWithButtons()
                ->collapsible()
                ->itemLabel(function (array $state): string {
                    $logo = $state['logo'] ?? null;
                    if (is_array($logo)) {
                        $logo = $logo[0] ?? null;
                    }

                    return filled($logo) ? basename((string) $logo) : 'لوگوی جدید';
                })
                ->defaultItems(0)
                ->maxItems(20)
                ->helperText('با «افزودن بعدی» هر لوگو را جدا آپلود کنید — زیر لوگوی اصلی در PDF'),
        ])->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        foreach (['company_name', 'phone', 'website', 'address', 'logo_path'] as $key) {
            $val = is_array($state[$key] ?? null) ? ($state[$key][0] ?? null) : ($state[$key] ?? null);
            SystemSetting::putValue('branding', $key, $val);
        }

        $partners = [];
        foreach ($state['partner_logos_items'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $logo = $row['logo'] ?? null;
            if (is_array($logo)) {
                $logo = $logo[0] ?? null;
            }
            if (filled($logo)) {
                $partners[] = (string) $logo;
            }
        }

        SystemSetting::putValue(
            'branding',
            'partner_logos',
            json_encode(array_values(array_unique($partners)), JSON_UNESCAPED_UNICODE),
        );

        Notification::make()->title('ذخیره شد')->success()->send();
    }
}
