<?php

namespace App\Filament\Pages;

use App\Services\Warehouse\CartonScanLookupService;
use App\Services\Warehouse\WarrantyActivationService;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class WarehouseCartonScanPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-qr-code';

    protected static string $view = 'filament.pages.warehouse-carton-scan';

    protected static ?string $navigationLabel = 'اسکن کارتن / تایم‌لاین';

    protected static ?string $title = 'مسیر کارتن (تایم‌لاین)';

    protected static ?string $navigationGroup = 'بارکد انبار';

    protected static ?int $navigationSort = 6;

    public ?array $data = [];

    /** @var array<string, mixed>|null */
    public ?array $result = null;

    public ?string $error = null;

    public ?string $warrantyMobile = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('warehouse.scan') ?? false;
    }

    public function mount(): void
    {
        $preset = trim((string) request()->query('serial', ''));
        if ($preset !== '') {
            $this->form->fill(['serial' => $preset]);
            $this->lookup();
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('serial')
                    ->label('سریال / بارکد کارتن')
                    ->placeholder('مثال: BRB-VR-DEMO0501-01-N')
                    ->required()
                    ->suffixIcon('heroicon-o-qr-code')
                    ->extraInputAttributes([
                        'autofocus' => true,
                        'class' => 'font-mono text-lg tracking-wide',
                        'wire:keydown.enter' => 'lookup',
                    ]),
            ])
            ->statePath('data');
    }

    public function lookup(): void
    {
        $this->error = null;
        $this->result = null;
        $data = $this->form->getState();
        try {
            $this->result = app(CartonScanLookupService::class)->bySerial((string) $data['serial']);
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function activateWarranty(): void
    {
        if (! auth()->user()?->can('warehouse.warranty')) {
            Notification::make()->title('دسترسی ندارید')->danger()->send();

            return;
        }

        $data = $this->form->getState();
        $serial = (string) ($data['serial'] ?? '');
        try {
            $result = app(WarrantyActivationService::class)->activate(
                $serial,
                auth()->user(),
                $this->warrantyMobile !== '' ? $this->warrantyMobile : null,
            );
            $this->result = app(CartonScanLookupService::class)->bySerial($serial);
            Notification::make()
                ->title('گارانتی فعال شد')
                ->body('کد گارانتی: '.$result['warranty_code'])
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title('خطا')->body($e->getMessage())->danger()->send();
        }
    }
}