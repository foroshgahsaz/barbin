<?php

use App\Models\CatalogProduct;
use App\Models\ProductImage;
use App\Models\SalesFile;
use App\Services\Pdf\SalesPdfGenerator;
use App\Support\BarbinPermissions;
use App\Support\DeployProbe;
use App\Support\LoggingPaths;
use App\Support\MediaPath;
use App\Support\ProductCode;
use App\Support\ProductImageLookup;
use App\Support\SalesOutputFilter;
use App\Support\StorageDiagnostics;
use App\Support\StoragePaths;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('barbin:label-zpl-sample {--output= : مسیر ذخیره فایل .zpl} {--config-defaults : فقط از config/barbin.php (بدون ذخیره ادمین)}', function () {
    if ($this->option('config-defaults')) {
        app()->instance('barbin.label_zpl_config_defaults', true);
    }

    $generator = app(\App\Services\Warehouse\CartonLabelZplGenerator::class);
    $zpl = $generator->renderSample();
    $dim = $generator->dimensions();
    $output = $this->option('output');

    if (is_string($output) && $output !== '') {
        file_put_contents($output, $zpl);
        $this->info('ZPL sample written: '.$output);
        $this->line(sprintf(
            'Size: %dx%d mm (%dx%d dots @ %d dpi)',
            (int) $dim['width_mm'],
            (int) $dim['height_mm'],
            $dim['width_dots'],
            $dim['height_dots'],
            $dim['dpi'],
        ));

        return;
    }

    $this->line($zpl);
})->purpose('نمونه ZPL برای Zebra GK888t (stdout یا --output=path)');

Artisan::command('barbin:verify-deploy', function () {
    $report = DeployProbe::report();
    $allOk = true;

    foreach ($report['checks'] as $row) {
        $this->line(($row['ok'] ? '[OK]' : '[MISSING]').' '.$row['label']);
        if (! $row['ok']) {
            $allOk = false;
        }
    }

    $this->newLine();
    $this->line('Barbin release: '.($report['release'] ?? 'unknown'));
    $this->line($report['expected_merge']);
    if (! empty($report['deploy_hint'])) {
        $this->line($report['deploy_hint']);
    }
    $this->line('فونت: '.$report['urls']['peyda_font']);
    $this->line('JSON: '.($report['urls']['deploy_status'] ?? url('/deploy-status')));
    $this->line('Permissions in DB: '.Permission::count());

    if (is_file(base_path('.git/HEAD'))) {
        $this->line('HEAD: '.trim((string) file_get_contents(base_path('.git/HEAD'))));
    }

    if (! $allOk) {
        $this->error('کد قدیمی یا ناقص — Runflare را از main Redeploy کنید (بدون کش image).');
    }

    return $allOk ? 0 : 1;
})->purpose('بررسی deploy نسخه جدید');

Artisan::command('barbin:sync-permissions', function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    foreach (BarbinPermissions::names() as $name) {
        Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    $super = Role::query()->where('name', 'super_admin')->first();
    if ($super !== null) {
        $super->syncPermissions(BarbinPermissions::names());
    }

    $this->info('دسترسی‌ها همگام شد. تعداد: '.Permission::count());

    return 0;
})->purpose('ایجاد دسترسی‌های جدید در DB و به‌روزرسانی super_admin');

Artisan::command('barbin:warehouse-bootstrap', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('warehouses')) {
        $this->error('جدول warehouses نیست — ابتدا: php artisan migrate --force');

        return 1;
    }

    $this->call('db:seed', ['--class' => 'Database\\Seeders\\WarehouseSeeder', '--force' => true]);
    $this->call('barbin:sync-permissions');
    $this->info('انبارها و دسترسی‌های بارکد آماده است.');

    return 0;
})->purpose('سید انبارها + همگام‌سازی دسترسی‌های ماژول بارکد');

Artisan::command('barbin:warehouse-demo-seed {--fresh : حذف داده دمو قبلی و seed مجدد}', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('carton_units')) {
        $this->error('ماژول بارکد migrate نشده — php artisan migrate --force');

        return 1;
    }

    if ($this->option('fresh')) {
        \Database\Seeders\WarehouseDemonstrationSeeder::purgeDemoData();
        $this->info('داده دمو انبار پاک شد.');
    }

    $this->call('db:seed', ['--class' => 'Database\\Seeders\\WarehouseDemonstrationSeeder', '--force' => true]);
    $this->call('barbin:sync-permissions');

    return 0;
})->purpose('سیدر کامل دمو بارکد انبار (موجودی، حواله، انتقال، خروج، گارانتی، PDF نمونه)');

Artisan::command('barbin:warehouse-sync-finance-imports', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('finance_inventory_imports')) {
        $this->error('migrate نشده');

        return 1;
    }

    $batches = \App\Models\InventoryImportBatch::query()
        ->where('status', \App\Enums\ImportBatchStatus::Confirmed)
        ->whereDoesntHave('financeImport')
        ->get();

    if ($batches->isEmpty()) {
        $this->info('همه بارگذاری‌های تأییدشده لینک بارکد دارند.');

        return 0;
    }

    $sync = app(\App\Services\Warehouse\FinanceInventoryImportService::class);
    foreach ($batches as $batch) {
        $sync->syncFromInventoryBatch($batch);
        $this->line('Batch #'.$batch->id.' — '.$batch->original_filename);
    }

    $this->info('تعداد همگام‌شده: '.$batches->count());

    return 0;
})->purpose('ساخت رکورد بارکد/مغایرت برای بارگذاری‌های قدیمی بدون لینک');

Artisan::command('barbin:seed-demo {--force : بدون تأیید}', function () {
    if (! $this->option('force') && ! $this->confirm('داده دمو ~۳ ماه اضافه می‌شود (بدون حذف داده فعلی). ادامه؟', true)) {
        return 1;
    }
    $this->call('db:seed', ['--class' => 'Database\\Seeders\\BarbinDemoThreeMonthSeeder', '--force' => true]);
    $this->info('Demo seeded. لاگین: sales@barbin.local / warehouse@barbin.local — password');

    return 0;
})->purpose('سیدر نمایشی ۳ ماه موجودی، فروش و مشتری');

Artisan::command('barbin:test-pdf {sales_file_id? : شناسه فایل فروش}', function () {
    $id = $this->argument('sales_file_id');
    $salesFile = $id
        ? SalesFile::query()->find($id)
        : SalesFile::query()->latest('id')->first();

    if (! $salesFile) {
        $this->error('فایل فروشی در دیتابیس نیست.');

        return 1;
    }

    $this->line('Sales file #'.$salesFile->id.' — '.$salesFile->title);

    try {
        $path = app(SalesPdfGenerator::class)->generate($salesFile);
        $absolute = StoragePaths::absolutePath($path);
        $size = is_file($absolute) ? filesize($absolute) : 0;
        $this->info('PDF_OK');
        $this->line('relative: '.$path);
        $this->line('absolute: '.$absolute);
        $this->line('bytes: '.$size);

        return 0;
    } catch (Throwable $e) {
        $this->error('PDF_FAIL: '.$e->getMessage());

        return 1;
    }
})->purpose('تست تولید PDF بدون tinker');

Artisan::command('barbin:storage-diagnose', function () {
    $report = StorageDiagnostics::run();
    $this->line(StorageDiagnostics::formatForConsole($report));

    $allOk = collect($report['write_probes'])->every(fn (array $p) => $p['ok']);

    return $allOk ? 0 : 1;
})->purpose('خطایابی مجوز storage (Runflare)');

Artisan::command('barbin:storage-repair', function () {
    if (trim((string) shell_exec('whoami 2>/dev/null')) !== 'root') {
        $this->warn('این دستور فقط با root در shell پاد مؤثر است (ترمینال Runflare).');
        $this->line('خروجی دستورات پیشنهادی:');
        $report = StorageDiagnostics::run();
        foreach ($report['fix_as_root'] as $cmd) {
            $this->line('  '.$cmd);
        }

        return 1;
    }

    $report = StorageDiagnostics::run();
    foreach ($report['fix_as_root'] as $cmd) {
        $this->line('$ '.$cmd);
        passthru($cmd, $code);
        if ($code !== 0) {
            $this->error('دستور ناموفق: '.$cmd);
        }
    }

    return $this->call('barbin:ensure-storage');
})->purpose('تعمیر chown/chmod storage (root در پاد)');

Artisan::command('barbin:ensure-storage', function () {
    LoggingPaths::ensureWritableTree();

    StoragePaths::touchStorageTree();

    $publicRoot = (string) config('filesystems.disks.public.root');
    $webUser = StorageDiagnostics::webPhpUser();
    if ($webUser === 'root' || $webUser === 'unknown') {
        $webUser = 'www-data';
    }

    if ($publicRoot !== '') {
        foreach (['', 'product-images', 'product-images-uploads', 'livewire-tmp', 'branding'] as $sub) {
            $dir = $sub === '' ? $publicRoot : $publicRoot.'/'.$sub;
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
        }

        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            passthru('chown -R '.escapeshellarg($webUser).':'.escapeshellarg($webUser).' '.escapeshellarg($publicRoot), $chownCode);
            if ($chownCode === 0) {
                $this->info("chown {$webUser} → {$publicRoot}");
            }
            passthru('chmod -R ug+rwx '.escapeshellarg($publicRoot));
        }
    }

    $link = public_path('storage');
    $target = $publicRoot !== '' ? realpath($publicRoot) : false;
    if ($target !== false) {
        if (is_link($link)) {
            $current = readlink($link);
            if ($current !== $target && $current !== $publicRoot) {
                @unlink($link);
            }
        } elseif (file_exists($link) && ! is_dir($link)) {
            @unlink($link);
        }
        if (! file_exists($link)) {
            if (@symlink($target, $link)) {
                $this->info('Symlink public/storage → '.$target);
            } else {
                $this->warn('ساخت symlink ناموفق — دستی: ln -sfn '.$target.' '.$link);
            }
        } else {
            $this->info('Symlink موجود: '.$link.' → '.(is_link($link) ? (string) readlink($link) : 'not a link'));
        }
    }
    $probe = 'sales-pdfs/.write-test';
    try {
        StoragePaths::putGeneratedFile($probe, 'ok');
        foreach (['barbin', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($probe)) {
                Storage::disk($disk)->delete($probe);
            }
        }
        $this->info('storage/app/private قابل نوشتن است.');
        $this->line('barbin root: '.(string) config('filesystems.disks.barbin.root'));
        $this->line('local root: '.(string) config('filesystems.disks.local.root'));
    } catch (Throwable $e) {
        $this->error($e->getMessage());
        $this->newLine();
        $this->call('barbin:storage-diagnose');

        return 1;
    }

    return 0;
})->purpose('ساخت پوشه‌های PDF/Excel و بررسی مجوز storage');

Artisan::command('barbin:publish-product-images', function () {
    $published = 0;
    foreach (ProductImage::query()->cursor() as $image) {
        foreach (['file_path', 'thumbnail_path'] as $field) {
            $rel = $image->{$field};
            if (! filled($rel)) {
                continue;
            }
            if (Storage::disk('public')->exists($rel)) {
                continue;
            }
            $src = null;
            foreach (['local', 'barbin'] as $disk) {
                if (Storage::disk($disk)->exists($rel)) {
                    $src = $disk;
                    break;
                }
            }
            if ($src === null) {
                $this->warn('یافت نشد: '.$rel);

                continue;
            }
            $dir = dirname(str_replace('\\', '/', $rel));
            if ($dir !== '.' && $dir !== '') {
                @Storage::disk('public')->makeDirectory($dir);
            }
            $binary = Storage::disk($src)->get($rel);
            if (Storage::disk('public')->put($rel, $binary)) {
                $published++;
                $this->line('→ public: '.$rel);
            }
        }
    }
    $this->info("منتشر شد: {$published} فایل");
    $this->call('barbin:ensure-storage');

    return 0;
})->purpose('کپی تصاویر محصول از دیسک خصوصی به public/storage برای URL وب');

Artisan::command('barbin:diagnose-pdf-images {salesFileId}', function (int $salesFileId) {
    $file = SalesFile::query()->with('items')->find($salesFileId);
    if ($file === null) {
        $this->error('SalesFile not found: '.$salesFileId);

        return 1;
    }
    $items = SalesOutputFilter::filterItems($file->items);
    $codes = collect($items)->pluck('product_code')->unique()->values();
    $map = ProductImageLookup::mapForSalesItems($items);
    $this->info('items in PDF: '.$codes->count());
    $this->info('images resolved: '.count($map));
    foreach ($codes->take(20) as $code) {
        $norm = ProductCode::normalize($code);
        $path = $map[$norm] ?? null;
        $catalogState = ProductImageLookup::resolveStatus((string) $code);
        $pdf = $path !== null ? 'OK' : 'MISSING';
        $this->line("{$norm} | catalog={$catalogState} | pdf={$pdf}");
    }

    $this->newLine();
    $this->line('NOT_IN_CATALOG = کد در کاتالوگ نیست (موجودی/مرجع را ثبت یا کد Excel را اصلاح کنید)');
    $this->line('QUEUE_NO_IMAGE = در صف تصاویر است؛ در ادمین تصویر بگذارید');

    return 0;
})->purpose('خطایابی تصاویر PDF برای یک فایل فروش');

Artisan::command('barbin:verify-media {path?}', function (?string $path = null) {
    $this->info('APP_URL: '.config('app.url'));
    $this->info('public root: '.config('filesystems.disks.public.root'));
    $this->line('symlink: '.(is_link(public_path('storage')) ? 'OK '.readlink(public_path('storage')) : 'MISSING'));

    if (filled($path)) {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, '/storage/')) {
            $path = ltrim(substr($path, strlen('/storage/')), '/');
        }
        $info = StorageDiagnostics::inspectMediaRelativePath($path);
        foreach (StorageDiagnostics::formatMediaInspect($info) as $line) {
            $this->line($line);
        }

        return (! empty($info['exists']) && ! empty($info['web_readable'])) ? 0 : 1;
    }

    $sample = CatalogProduct::query()->whereNotNull('product_image_id')->with('image')->first();
    if ($sample === null) {
        $this->warn('هیچ محصولی با تصویر نیست.');

        return 0;
    }
    $rel = $sample->image?->file_path;
    $this->line('sample code: '.$sample->product_code);
    $this->line('file_path: '.$rel);
    $this->line('exists: '.(MediaPath::exists((string) $rel) ? 'yes' : 'no'));
    $this->line('browser: '.(MediaPath::browserUrl($rel) ?? '—'));

    return 0;
})->purpose('بررسی symlink، APP_URL و یک نمونه تصویر کاتالوگ');

Artisan::command('barbin:reset-operational-data {--dry-run : فقط شمارش} {--keep-files : عدم حذف PDF/اکسل/لیبل از storage} {--drop-catalog-without-image : حذف ردیف‌های کاتالوگ بدون تصویر (پیش‌فرض: نگه داشتن همه محصولات)} {--force : بدون تأیید (روی production الزامی)}', function () {
    $service = app(\App\Services\Maintenance\OperationalDataResetService::class);
    $dropCatalog = (bool) $this->option('drop-catalog-without-image');

    $counts = $service->dryRunCounts($dropCatalog);
    $catalogTotal = \App\Models\CatalogProduct::query()->count();
    $catalogWithImage = \App\Models\CatalogProduct::query()->whereNotNull('product_image_id')->count();

    $this->warn('این عملیات غیرقابل بازگشت است — داده عملیاتی پاک می‌شود؛ کاتالوگ و تصاویر به‌صورت پیش‌فرض می‌مانند.');
    $this->line('محصولات کاتالوگ (همه ردیف‌ها، با/بدون تصویر): '.$catalogTotal.' — از این‌ها '.$catalogWithImage.' تا تصویر دارند.');
    if ($dropCatalog) {
        $this->line('با --drop-catalog-without-image ردیف بدون تصویر حذف می‌شود: '.($counts['catalog_products_without_image'] ?? 0));
    } else {
        $this->line('هیچ ردیف کاتالوگی حذف نمی‌شود (صف تصاویر و کدهای بدون عکس حفظ می‌شوند).');
    }
    $this->newLine();
    $this->info('نگه می‌شود: users، roles، catalog_products، product_images، product_image_codes، بسته‌بندی/BOM کاتالوگ، تنظیمات برچسب، system_settings، انبارها (ساختار)');
    $this->line('حذف می‌شود: موجودی، فروش، مشتری، حواله‌ها، کارتن‌ها، مغایرت مالی، لاگ‌ها، ...');
    $this->newLine();

    foreach ($counts as $label => $n) {
        if ($n > 0) {
            $this->line(sprintf('  %s: %d', $label, $n));
        }
    }

    if ($this->option('dry-run')) {
        $this->info('حالت dry-run — تغییری اعمال نشد.');

        return 0;
    }

    $onProduction = app()->environment('production');
    if ($onProduction && ! $this->option('force')) {
        $this->error('روی production باید --force بدهید (پیشنهاد: ابتدا backup دیتابیس و storage).');

        return 1;
    }

    if (! $this->option('force') && ! $this->confirm('ادامه و حذف داده‌های عملیاتی؟', false)) {
        return 1;
    }

    $result = $service->execute(
        deleteGeneratedFiles: ! $this->option('keep-files'),
        dropCatalogWithoutImage: $dropCatalog,
    );

    $this->info('انجام شد. ردیف کاتالوگ باقی‌مانده: '.$result['catalog_kept'].' — حذف‌شده: '.$result['catalog_removed']);
    if (! $this->option('keep-files')) {
        $this->line('پوشه‌های sales-pdfs، inventory-uploads، warehouse-labels و ... از دیسک barbin/local پاک شدند (product-images دست‌نخورده).');
    }

    return 0;
})->purpose('حذف داده عملیاتی؛ نگه داشتن کل کاتالوگ محصولات و تصاویر (پیش‌فرض)');
