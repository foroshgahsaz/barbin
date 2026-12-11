<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\BrandingSettingsPage;
use App\Filament\Pages\ExecutiveAnalyticsPage;
use App\Filament\Pages\LaravelLogViewerPage;
use App\Filament\Pages\SmsSettingsPage;
use App\Filament\Pages\BarcodeLabelSettingsPage;
use App\Filament\Pages\WarehouseAnalyticsPage;
use App\Filament\Pages\WarehouseCartonScanPage;
use App\Filament\Pages\WarehouseVarianceReportPage;
use App\Filament\Resources\CatalogProductPackingResource;
use App\Filament\Resources\WarehouseInboundReceiptResource;
use App\Filament\Resources\WarehouseOutboundReceiptResource;
use App\Filament\Resources\WarehouseTransferReceiptResource;
use App\Filament\Resources\WarehouseResource;
use App\Filament\Resources\ApplicationErrorLogResource;
use App\Filament\Resources\AuditLogResource;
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
use App\Filament\Resources\UserResource;
use App\Filament\Widgets\BarbinStatsWidget;
use App\Filament\Widgets\ExecutiveSummaryWidget;
use App\Filament\Widgets\RecentSalesFilesWidget;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Enums\ThemeMode;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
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
            ->colors([
                'primary' => Color::hex('#f59e0b'),
                'gray' => Color::Zinc,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->defaultThemeMode(ThemeMode::Light)
            ->darkMode(true)
            ->spa()
            ->sidebarCollapsibleOnDesktop()
            ->sidebarFullyCollapsibleOnDesktop()
            ->maxContentWidth(MaxWidth::Full)
            ->breadcrumbs(true)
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
                PdfAccessTokenResource::class,
                WarehouseResource::class,
                CatalogProductPackingResource::class,
                WarehouseInboundReceiptResource::class,
                WarehouseTransferReceiptResource::class,
                WarehouseOutboundReceiptResource::class,
            ])
            ->pages([
                Dashboard::class,
                SmsSettingsPage::class,
                BrandingSettingsPage::class,
                WarehouseAnalyticsPage::class,
                ExecutiveAnalyticsPage::class,
                LaravelLogViewerPage::class,
                WarehouseCartonScanPage::class,
                WarehouseVarianceReportPage::class,
                BarcodeLabelSettingsPage::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                BarbinStatsWidget::class,
                RecentSalesFilesWidget::class,
                ExecutiveSummaryWidget::class,
                Widgets\AccountWidget::class,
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
