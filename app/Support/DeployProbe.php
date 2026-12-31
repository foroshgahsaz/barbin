<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

class DeployProbe
{
    /**
     * @return array<int, array{key: string, label: string, ok: bool}>
     */
    public static function checks(): array
    {
        $messengerSource = is_file(app_path('Models/Messenger.php'))
            ? (string) file_get_contents(app_path('Models/Messenger.php'))
            : '';

        return [
            [
                'key' => 'peyda_font',
                'label' => 'فونت Peyda (woff2)',
                'ok' => is_file(public_path('fonts/PeydaWebVF.woff2')),
            ],
            [
                'key' => 'peyda_css',
                'label' => 'استایل فونت (peyda-font.css)',
                'ok' => is_file(public_path('css/peyda-font.css')),
            ],
            [
                'key' => 'messenger_encrypted_cast',
                'label' => 'رمزنگاری bot_token (Laravel 12)',
                'ok' => str_contains($messengerSource, "'bot_token' => 'encrypted'")
                    && ! str_contains($messengerSource, 'AsEncryptedString'),
            ],
            [
                'key' => 'laravel_log_viewer',
                'label' => 'صفحه لاگ خطاها',
                'ok' => is_file(app_path('Filament/Pages/LaravelLogViewerPage.php')),
            ],
            [
                'key' => 'telegram_driver',
                'label' => 'درایور تلگرام',
                'ok' => is_file(app_path('Services/Messengers/TelegramDriver.php')),
            ],
            [
                'key' => 'jalali',
                'label' => 'تاریخ شمسی',
                'ok' => is_file(app_path('Support/JalaliDate.php')),
            ],
            [
                'key' => 'analytics_charts',
                'label' => 'نمودارهای تحلیل',
                'ok' => is_file(app_path('Filament/Widgets/Analytics/StockStatusDoughnutChart.php')),
            ],
            [
                'key' => 'storage_paths',
                'label' => 'PDF/Excel (StoragePaths)',
                'ok' => is_file(app_path('Support/StoragePaths.php')),
            ],
            [
                'key' => 'application_error_logs',
                'label' => 'جدول لاگ خطا در ادمین',
                'ok' => Schema::hasTable('application_error_logs'),
            ],
            [
                'key' => 'pdf_card_group',
                'label' => 'PDF ادغام واریانت (SalesPdfCardGrouper)',
                'ok' => is_file(app_path('Support/SalesPdfCardGrouper.php'))
                    && is_file(app_path('Support/SalesProductTitle.php')),
            ],
            [
                'key' => 'npm_build_skip',
                'label' => 'Runflare npm build بدون Vite',
                'ok' => is_file(base_path('package.json'))
                    && str_contains((string) file_get_contents(base_path('package.json')), 'Skip Vite on deploy'),
            ],
            [
                'key' => 'mpdf_qrcode',
                'label' => 'QR روی PDF برچسب (mpdf/qrcode)',
                'ok' => class_exists(\Mpdf\QrCode\QrCode::class),
            ],
            [
                'key' => 'outbound_destinations',
                'label' => 'گزارش مقاصد خروج',
                'ok' => is_file(app_path('Filament/Pages/WarehouseOutboundDestinationsPage.php'))
                    && is_file(app_path('Services/Warehouse/OutboundDestinationReportService.php')),
            ],
            [
                'key' => 'outbound_create_form',
                'label' => 'فرم ایجاد حواله خروج (شماره قفل + جستجوی مقصد)',
                'ok' => is_file(app_path('Support/Warehouse/OutboundDestinationOptions.php')),
            ],
            [
                'key' => 'warehouse_camera_scan',
                'label' => 'اسکن بارکد با دوربین موبایل',
                'ok' => is_file(public_path('js/barbin-barcode-camera.js'))
                    && is_file(public_path('js/zxing-browser.min.js'))
                    && filesize(public_path('js/zxing-browser.min.js')) > 100_000
                    && array_key_exists('warehouse.scan_camera', \App\Support\BarbinPermissions::labels()),
            ],
            [
                'key' => 'outlook_admin_theme',
                'label' => 'تم Outlook ادمین (ریل، ستون منو، جدول و فرم)',
                'ok' => is_file(app_path('Support/Filament/OutlookShell.php'))
                    && is_file(public_path('js/barbin-outlook-shell.js'))
                    && is_file(public_path('css/barbin-filament-admin.css'))
                    && str_contains((string) file_get_contents(public_path('css/barbin-filament-admin.css')), 'barbin-outlook')
                    && str_contains((string) file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php')), 'barbin-outlook-shell.js'),
            ],
            [
                'key' => 'zebra_zpl_sample',
                'label' => 'نمونه ZPL لیبل (Zebra GK888t)',
                'ok' => is_file(app_path('Services/Warehouse/CartonLabelZplGenerator.php'))
                    && is_file(public_path('samples/barbin-zebra-gk888t-sample-100x50mm.zpl'))
                    && str_contains((string) file_get_contents(base_path('routes/web.php')), 'warehouse.labels.zpl.sample'),
            ],
            [
                'key' => 'zebra_qz_print',
                'label' => 'چاپ Zebra با QZ Tray (حواله / ایمپورت)',
                'ok' => is_file(public_path('js/barbin-zebra-print.js'))
                    && str_contains((string) file_get_contents(base_path('routes/web.php')), 'warehouse.labels.zpl.job'),
            ],
            [
                'key' => 'zpl_persian_font',
                'label' => 'فونت فارسی ZPL (DejaVu/Peyda + ^GFA)',
                'ok' => \App\Support\Warehouse\PeydaRasterFont::resolveTtfPath() !== null
                    && class_exists(\App\Support\Warehouse\ZplPersianTextRaster::class),
            ],
            [
                'key' => 'zpl_persian_glyphs',
                'label' => 'اتصال حروف فارسی ZPL (ar-php)',
                'ok' => class_exists(\ArPHP\I18N\Arabic::class)
                    && \App\Support\Warehouse\ZplPersianTextShaper::isAvailable(),
            ],
            [
                'key' => 'carton_label_printed_at',
                'label' => 'ستون label_printed_at (ثبت چاپ Zebra)',
                'ok' => \Illuminate\Support\Facades\Schema::hasColumn('carton_units', 'label_printed_at'),
            ],
            [
                'key' => 'fullscreen_alert_js',
                'label' => 'پاپ‌آپ تمام‌صفحه خطا (barbin-fullscreen-alert.js)',
                'ok' => is_file(public_path('js/barbin-fullscreen-alert.js'))
                    && str_contains((string) file_get_contents(public_path('js/barbin-fullscreen-alert.js')), 'openBarbinFullscreenAlert'),
            ],
        ];
    }

    public static function allOk(): bool
    {
        foreach (self::checks() as $row) {
            if (! $row['ok']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{ok: bool, checks: array<int, array{key: string, label: string, ok: bool}>, expected_merge: string, deploy_hint: string, urls: array<string, string>}
     */
    public static function report(): array
    {
        $release = (string) config('barbin.release', 'unknown');

        return [
            'ok' => self::allOk(),
            'release' => $release,
            'checks' => self::checks(),
            'expected_merge' => 'release='.$release.' — چاپ Zebra QZ + لیبل 100×50',
            'deploy_hint' => 'بعد از Redeploy: Ctrl+F5 — ZPL فارسی از Peyda (public/fonts/PeydaWeb-Regular.ttf)',
            'urls' => [
                'peyda_css' => url('/css/peyda-font.css'),
                'peyda_font' => url('/fonts/PeydaWebVF.woff2'),
                'admin_css' => asset('css/barbin-filament-admin.css?v=20261230-outlook17'),
                'outlook_shell_js' => asset('js/barbin-outlook-shell.js?v=20261230-outlook3'),
                'deploy_status' => url('/deploy-status'),
            ],
        ];
    }
}