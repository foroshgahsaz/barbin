<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\BarcodeLabelSettingsPage;
use App\Filament\Pages\BrandingSettingsPage;
use App\Filament\Pages\ExecutiveAnalyticsPage;
use App\Filament\Pages\InventorySettingsPage;
use App\Filament\Pages\MessengerPdfSettingsPage;
use App\Filament\Pages\LaravelLogViewerPage;
use App\Filament\Pages\SmsSettingsPage;
use App\Filament\Pages\WarehouseAnalyticsPage;
use App\Filament\Pages\WarehouseCartonContentInspectionPage;
use App\Filament\Pages\WarehouseCartonScanPage;
use App\Filament\Pages\WarehouseOutboundDestinationsPage;
use App\Filament\Pages\WarehouseVarianceReportPage;
use App\Filament\Resources\ApplicationErrorLogResource;
use App\Filament\Resources\AuditLogResource;
use App\Filament\Resources\CartonUnitResource;
use App\Filament\Resources\CatalogProductCartonContentResource;
use App\Filament\Resources\CatalogProductPackingResource;
use App\Filament\Resources\CatalogProductResource;
use App\Filament\Resources\CustomerGroupResource;
use App\Filament\Resources\CustomerResource;
use App\Filament\Resources\DeliveryLogResource;
use App\Filament\Resources\InventoryImportBatchResource;
use App\Filament\Resources\InventorySnapshotResource;
use App\Filament\Resources\MessengerResource;
use App\Filament\Resources\PdfAccessTokenResource;
use App\Filament\Resources\ProductImageQueueResource;
use App\Filament\Resources\RoleResource;
use App\Filament\Resources\SalesFileResource;
use App\Filament\Resources\SystemBackupResource;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\WarehouseInboundReceiptResource;
use App\Filament\Resources\WarehouseOutboundReceiptResource;
use App\Filament\Resources\WarehouseResource;
use App\Filament\Resources\WarehouseTransferReceiptResource;
use App\Filament\Pages\BarbinDashboard;
use App\Filament\Widgets\BarbinStatsWidget;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('Barbin')
            ->font('Peyda', url: '/css/peyda-font.css', provider: LocalFontProvider::class)
            ->darkMode(false)
            ->sidebarWidth('13.125rem')
            ->maxContentWidth(MaxWidth::Full)
            ->colors([
                'primary' => Color::hex('#0067b8'),
            ])
            ->navigationGroups([
                NavigationGroup::make('فروش'),
                NavigationGroup::make('انبار'),
                NavigationGroup::make('بارکد انبار'),
                NavigationGroup::make('گزارش‌ها'),
                NavigationGroup::make('تنظیمات'),
            ])
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): string => '<link rel="stylesheet" href="'.asset('css/barbin-filament-admin.css?v=20270101-backup-btn').'" data-navigate-track />',
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.hooks.outlook-head')->render()
                    .(auth()->check() ? view('filament.hooks.zebra-print-config')->render() : ''),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn (): string => view('filament.hooks.outlook-brand')->render(),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): string => view('filament.hooks.outlook-search')->render(),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_AFTER,
                fn (): string => view('filament.hooks.outlook-chrome')->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn (): string => view('filament.hooks.outlook-folder-sidebar')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => (auth()->check()
                    ? view('filament.hooks.barbin-fullscreen-alert')->render()
                    : '')
                    .view('filament.hooks.outlook-app-rail')->render(),
            )
            ->renderHook(
                PanelsRenderHook::SCRIPTS_AFTER,
                fn (): string => '<script src="'.asset('js/barbin-barcode-camera.js?v=20261219-live-scan').'" defer></script>'
                    .'<script src="'.asset('js/barbin-outlook-shell.js?v=20270101-backup-btn').'" defer></script>'
                    .(auth()->check()
                        ? '<script src="https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.js" defer></script>'
                        .'<script src="'.asset('js/barbin-zebra-print.js?v=20261231-fs-alert').'" defer></script>'
                        .'<script src="'.asset('js/barbin-fullscreen-alert.js?v=20261231-fs-alert2').'" defer></script>'
                        : ''),
            )
            ->resources([
                InventoryImportBatchResource::class,
                InventorySnapshotResource::class,
                SalesFileResource::class,
                CustomerResource::class,
                CustomerGroupResource::class,
                CatalogProductResource::class,
                ProductImageQueueResource::class,
                DeliveryLogResource::class,
                UserResource::class,
                RoleResource::class,
                ApplicationErrorLogResource::class,
                MessengerResource::class,
                AuditLogResource::class,
                SystemBackupResource::class,
                PdfAccessTokenResource::class,
                WarehouseResource::class,
                CartonUnitResource::class,
                CatalogProductPackingResource::class,
                CatalogProductCartonContentResource::class,
                WarehouseInboundReceiptResource::class,
                WarehouseTransferReceiptResource::class,
                WarehouseOutboundReceiptResource::class,
            ])
            ->pages([
                BarbinDashboard::class,
                InventorySettingsPage::class,
                MessengerPdfSettingsPage::class,
                SmsSettingsPage::class,
                BrandingSettingsPage::class,
                WarehouseAnalyticsPage::class,
                ExecutiveAnalyticsPage::class,
                LaravelLogViewerPage::class,
                WarehouseCartonScanPage::class,
                WarehouseCartonContentInspectionPage::class,
                WarehouseOutboundDestinationsPage::class,
                WarehouseVarianceReportPage::class,
                BarcodeLabelSettingsPage::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                BarbinStatsWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
