<?php

return [
    /*
    | بعد از هر دیپلوی این مقدار عوض می‌شود — با barbin:verify-deploy یا /deploy-status چک کنید.
    */
    'release' => '2026-12-30-dashboard-warehouse-charts',

    'backup' => [
        'enabled' => (bool) env('BARBIN_BACKUP_ENABLED', true),
        'retention_days' => (int) env('BARBIN_BACKUP_RETENTION_DAYS', 2),
        'storage_disk' => env('BARBIN_BACKUP_DISK', 'local'),
        'mysqldump_binary' => env('BARBIN_MYSQLDUMP_BINARY', ''),
        'storage_directory' => 'system-backups',
        'file_directories' => [
            'product-images',
            'product-images-uploads',
        ],
    ],

    'files_disk' => env('BARBIN_FILES_DISK', 'barbin'),
    'inventory' => [
        'code_headers' => ['کد کالا', 'کد', 'product_code', 'code'],
        'description_headers' => ['شرح کالا', 'شرح', 'description', 'title'],
        'unit_headers' => ['واحد', 'واحد کالا', 'unit'],
        'quantity_headers' => ['موجودی', 'مانده', 'qty', 'quantity', 'مقدار'],
        'purchase_price_headers' => ['قیمت خرید', 'قیمت تمام شده', 'purchase_price', 'cost'],
    ],
    'sales' => [
        'code_headers' => ['کد کالا', 'کد', 'product_code', 'code'],
        'description_headers' => ['شرح کالا', 'شرح', 'description'],
        'unit_headers' => ['واحد کالا', 'واحد', 'unit'],
        'price_headers' => ['مبلغ', 'قیمت', 'price', 'amount'],
    ],
    'pdf' => [
        'font_path' => storage_path('fonts/Vazirmatn-Regular.ttf'),
        'font_family' => 'vazirmatn',
        'catalog_image_max_width' => (int) env('BARBIN_PDF_IMAGE_WIDTH', 960),
        'catalog_image_quality' => (int) env('BARBIN_PDF_IMAGE_QUALITY', 90),
        'catalog_display_width_ratio' => (float) env('BARBIN_PDF_DISPLAY_WIDTH_RATIO', 0.92),
        'catalog_display_height_ratio' => (float) env('BARBIN_PDF_DISPLAY_HEIGHT_RATIO', 0.82),
        'catalog_logo_max_width' => (int) env('BARBIN_PDF_LOGO_WIDTH', 640),
        'partner_logo_max_width' => (int) env('BARBIN_PDF_PARTNER_LOGO_WIDTH', 192),
        'partner_logos_per_row' => (int) env('BARBIN_PDF_PARTNER_LOGOS_PER_ROW', 4),
        'cover_main_logo_width' => (int) env('BARBIN_PDF_COVER_MAIN_LOGO_WIDTH', 280),
        'cover_partner_logo_width' => (int) env('BARBIN_PDF_COVER_PARTNER_LOGO_WIDTH', 104),
        'cover_content_height_mm' => (int) env('BARBIN_PDF_COVER_HEIGHT_MM', 265),
        'catalog_embed_original' => (bool) env('BARBIN_PDF_CATALOG_ORIGINAL', true),
        'catalog_max_image_dpi' => (int) env('BARBIN_PDF_CATALOG_MAX_DPI', 1200),
        'messenger' => [
            'catalog_image_max_width' => (int) env('BARBIN_PDF_MESSENGER_IMAGE_WIDTH', 1600),
            'catalog_image_quality' => (int) env('BARBIN_PDF_MESSENGER_IMAGE_QUALITY', 88),
            'catalog_max_image_dpi' => (int) env('BARBIN_PDF_MESSENGER_MAX_DPI', 320),
        ],
    ],
    'messenger' => [
        'max_document_bytes' => (int) env('BARBIN_MESSENGER_MAX_PDF_BYTES', 8_388_608),
    ],
    'sales_output' => [
        'min_stock_quantity' => (int) env('BARBIN_SALES_MIN_STOCK', 5),
        'fallback_when_filter_empty' => (bool) env('BARBIN_SALES_OUTPUT_FALLBACK', true),
    ],
    'sms_ir' => [
        'base_url' => env('SMS_IR_BASE_URL', 'https://api.sms.ir/v1'),
    ],
    'telegram' => [
        'api_base' => env('TELEGRAM_API_BASE', 'https://api.telegram.org'),
    ],
    /*
    | Zebra GK888t (203 dpi) — یک برچسب = یک بلوک ^XA…^XZ. ابعاد را با رول واقعی تنظیم کنید.
    */
    'zpl' => [
        'dpi' => (int) env('BARBIN_ZPL_DPI', 203),
        'width_mm' => (float) env('BARBIN_ZPL_WIDTH_MM', 100),
        'height_mm' => (float) env('BARBIN_ZPL_HEIGHT_MM', 50),
        'quality_line' => 'H.T - GRADE A',
        'warranty_line_fa' => 'برای فعال سازی خدمات پس از فروش رمزینه را اسکن کنید',
        'qz_printer_name' => env('BARBIN_ZPL_PRINTER_NAME', ''),
        // dejavu = DejaVu Sans (mpdf، شبیه Tahoma روی سرور) | peyda = PeydaWeb-Regular.ttf
        'persian_raster_font' => env('BARBIN_ZPL_PERSIAN_RASTER_FONT', 'dejavu'),
        'persian_font_path' => env('BARBIN_ZPL_PERSIAN_FONT', ''),
        'description_font_size' => (int) env('BARBIN_ZPL_DESCRIPTION_FONT_SIZE', 32),
        'warranty_font_size' => (int) env('BARBIN_ZPL_WARRANTY_FONT_SIZE', 28),
        // چاپ تیره‌تر / بزرگ‌تر (GK888t): darkness 0–30، module بارکد معمولاً 2–4
        'darkness' => (int) env('BARBIN_ZPL_DARKNESS', 0),
        'barcode_module' => (int) env('BARBIN_ZPL_BARCODE_MODULE', 3),
        'barcode_height_dots' => (int) env('BARBIN_ZPL_BARCODE_HEIGHT', 150),
        'qr_mag' => (int) env('BARBIN_ZPL_QR_MAG', 7),
        'print_quantity_one' => filter_var(env('BARBIN_ZPL_PQ1', '1'), FILTER_VALIDATE_BOOL),
        'margin_top_mm' => (float) env('BARBIN_ZPL_MARGIN_TOP_MM', 0),
        'margin_bottom_mm' => (float) env('BARBIN_ZPL_MARGIN_BOTTOM_MM', 0),
        'margin_left_mm' => (float) env('BARBIN_ZPL_MARGIN_LEFT_MM', 0),
        'margin_right_mm' => (float) env('BARBIN_ZPL_MARGIN_RIGHT_MM', 0),
    ],
];
