<?php

namespace App\Filament\Pages;

use App\Models\Messenger;
use App\Services\Messengers\MessengerPdfSettings;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class MessengerPdfSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-arrow-up';

    protected static string $view = 'filament.pages.messenger-pdf-settings';

    protected static ?string $navigationLabel = 'پیام‌رسان و PDF';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'تنظیمات پیام‌رسان و PDF';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && ($user->can('settings.manage') || $user->can('messengers.manage'));
    }

    public function mount(): void
    {
        $this->form->fill([
            'catalog_image_max_width' => MessengerPdfSettings::catalogImageMaxWidth(),
            'catalog_image_quality' => MessengerPdfSettings::catalogImageQuality(),
            'catalog_max_image_dpi' => MessengerPdfSettings::catalogMaxImageDpi(),
            'max_document_bytes' => MessengerPdfSettings::maxDocumentBytes(),
            'outbound_auto_enabled' => MessengerPdfSettings::outboundAutoEnabled(),
            'outbound_messenger_id' => MessengerPdfSettings::outboundMessengerId(),
            'outbound_message_template' => MessengerPdfSettings::outboundMessageTemplate(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('PDF کاتالوگ برای ارسال پیام‌رسان')
                    ->description('مثل «ارسال به کانال» در فایل فروش — تصاویر سبک‌تر می‌شوند تا زیر سقف حجم فایل بمانند. پیام‌رسان (بله، تلگرام، …) را از بخش پیام‌رسان‌ها بسازید.')
                    ->schema([
                        TextInput::make('catalog_image_max_width')
                            ->label('حداکثر عرض تصویر (پیکسل)')
                            ->numeric()
                            ->minValue(400)
                            ->required(),
                        TextInput::make('catalog_image_quality')
                            ->label('کیفیت JPEG')
                            ->numeric()
                            ->minValue(50)
                            ->maxValue(100)
                            ->required(),
                        TextInput::make('catalog_max_image_dpi')
                            ->label('حداکثر DPI تصویر در PDF')
                            ->numeric()
                            ->minValue(96)
                            ->required(),
                        TextInput::make('max_document_bytes')
                            ->label('سقف حجم فایل PDF (بایت)')
                            ->numeric()
                            ->minValue(1_048_576)
                            ->helperText('پیش‌فرض حدود ۸ مگابایت — برای بله و تلگرام مناسب است.')
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('حواله خروج — ارسال خودکار بعد از صدور')
                    ->description('بعد از «صدور حواله»، PDF همان حواله به کانال پیام‌رسان انتخاب‌شده فرستاده می‌شود. بله و تلگرام (Bot API) پشتیبانی کامل دارند. برای روبیکا endpoint اختصاصی (ROUBIKA_SEND_ENDPOINT) لازم است.')
                    ->schema([
                        Toggle::make('outbound_auto_enabled')
                            ->label('فعال — ارسال خودکار PDF حواله')
                            ->live(),
                        Select::make('outbound_messenger_id')
                            ->label('پیام‌رسان و کانال')
                            ->options(fn () => Messenger::query()
                                ->where('is_active', true)
                                ->whereIn('driver', ['bale', 'telegram', 'rubika'])
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Messenger $m) => [
                                    $m->id => $m->name.' ('.match ($m->driver) {
                                        'bale' => 'بله',
                                        'telegram' => 'تلگرام',
                                        'rubika' => 'روبیکا',
                                        default => $m->driver,
                                    }.')',
                                ]))
                            ->searchable()
                            ->required(fn (callable $get) => (bool) $get('outbound_auto_enabled'))
                            ->visible(fn (callable $get) => (bool) $get('outbound_auto_enabled'))
                            ->helperText('توکن و شناسه کانال را در «پیام‌رسان‌ها» تنظیم کنید.'),
                        Textarea::make('outbound_message_template')
                            ->label('متن پیام همراه PDF')
                            ->rows(6)
                            ->visible(fn (callable $get) => (bool) $get('outbound_auto_enabled'))
                            ->helperText('جای‌نگهدارها: {receipt_number}، {destination}، {driver_name}، {vehicle_plate}، {warehouse}، {carton_count}، {shipped_date}'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        MessengerPdfSettings::saveFromForm($state);
        MessengerPdfSettings::applyRuntimeConfig();

        Notification::make()->title('تنظیمات پیام‌رسان ذخیره شد')->success()->send();
    }
}