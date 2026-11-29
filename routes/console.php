<?php

use App\Console\Commands\ResetAdminPasswordCommand;
use App\Support\DeployProbe;
use App\Support\StorageDiagnostics;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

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
    $this->line($report['expected_merge']);
    $this->line('فونت: '.$report['urls']['peyda_font']);
    $this->line('Permissions in DB: '.Permission::count());

    if (is_file(base_path('.git/HEAD'))) {
        $this->line('HEAD: '.trim((string) file_get_contents(base_path('.git/HEAD'))));
    }

    if (! $allOk) {
        $this->error('کد قدیمی یا ناقص — Runflare را از main Redeploy کنید (بدون کش image).');
    }

    return $allOk ? 0 : 1;
})->purpose('بررسی deploy نسخه جدید');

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
        ? \App\Models\SalesFile::query()->find($id)
        : \App\Models\SalesFile::query()->latest('id')->first();

    if (! $salesFile) {
        $this->error('فایل فروشی در دیتابیس نیست.');

        return 1;
    }

    $this->line('Sales file #'.$salesFile->id.' — '.$salesFile->title);

    try {
        $path = app(\App\Services\Pdf\SalesPdfGenerator::class)->generate($salesFile);
        $absolute = \App\Support\StoragePaths::absolutePath($path);
        $size = is_file($absolute) ? filesize($absolute) : 0;
        $this->info('PDF_OK');
        $this->line('relative: '.$path);
        $this->line('absolute: '.$absolute);
        $this->line('bytes: '.$size);

        return 0;
    } catch (\Throwable $e) {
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
    \App\Support\LoggingPaths::ensureWritableTree();

    \App\Support\StoragePaths::touchStorageTree();

    $publicRoot = (string) config('filesystems.disks.public.root');
    $webUser = \App\Support\StorageDiagnostics::webPhpUser();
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
        \App\Support\StoragePaths::putGeneratedFile($probe, 'ok');
        foreach (['barbin', 'local'] as $disk) {
            if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($probe)) {
                \Illuminate\Support\Facades\Storage::disk($disk)->delete($probe);
            }
        }
        $this->info('storage/app/private قابل نوشتن است.');
        $this->line('barbin root: '.(string) config('filesystems.disks.barbin.root'));
        $this->line('local root: '.(string) config('filesystems.disks.local.root'));
    } catch (\Throwable $e) {
        $this->error($e->getMessage());
        $this->newLine();
        $this->call('barbin:storage-diagnose');

        return 1;
    }

    return 0;
})->purpose('ساخت پوشه‌های PDF/Excel و بررسی مجوز storage');

Artisan::command('barbin:publish-product-images', function () {
    $published = 0;
    foreach (\App\Models\ProductImage::query()->cursor() as $image) {
        foreach (['file_path', 'thumbnail_path'] as $field) {
            $rel = $image->{$field};
            if (! filled($rel)) {
                continue;
            }
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($rel)) {
                continue;
            }
            $src = null;
            foreach (['local', 'barbin'] as $disk) {
                if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($rel)) {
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
                @\Illuminate\Support\Facades\Storage::disk('public')->makeDirectory($dir);
            }
            $binary = \Illuminate\Support\Facades\Storage::disk($src)->get($rel);
            if (\Illuminate\Support\Facades\Storage::disk('public')->put($rel, $binary)) {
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
    $file = \App\Models\SalesFile::query()->with('items')->find($salesFileId);
    if ($file === null) {
        $this->error('SalesFile not found: '.$salesFileId);

        return 1;
    }
    $items = \App\Support\SalesOutputFilter::filterItems($file->items);
    $codes = collect($items)->pluck('product_code')->unique()->values();
    $map = \App\Support\ProductImageLookup::mapForCodes($codes->all());
    $this->info('items in PDF: '.$codes->count());
    $this->info('images resolved: '.count($map));
    foreach ($codes->take(20) as $code) {
        $norm = \App\Support\ProductCode::normalize($code);
        $path = $map[$norm] ?? null;
        $catalog = \App\Models\CatalogProduct::query()->where('product_code', $norm)->with('image')->first();
        $status = $path !== null ? 'OK '.$path : 'MISSING';
        $imgId = $catalog?->product_image_id;
        $fp = $catalog?->image?->file_path;
        $abs = filled($fp) ? \App\Support\MediaPath::absolute((string) $fp) : null;
        $this->line("{$norm} | catalog_img={$imgId} | file={$fp} | disk_abs=".($abs ?? '—')." | pdf={$status}");
    }

    return 0;
})->purpose('خطایابی تصاویر PDF برای یک فایل فروش');

Artisan::command('barbin:verify-media', function () {
    $this->info('APP_URL: '.config('app.url'));
    $this->info('public root: '.config('filesystems.disks.public.root'));
    $this->line('symlink: '.(is_link(public_path('storage')) ? 'OK '.readlink(public_path('storage')) : 'MISSING'));
    $sample = \App\Models\CatalogProduct::query()->whereNotNull('product_image_id')->with('image')->first();
    if ($sample === null) {
        $this->warn('هیچ محصولی با تصویر نیست.');

        return 0;
    }
    $rel = $sample->image?->file_path;
    $this->line('sample code: '.$sample->product_code);
    $this->line('file_path: '.$rel);
    $this->line('exists: '.(\App\Support\MediaPath::exists((string) $rel) ? 'yes' : 'no'));
    $this->line('browser: '.(\App\Support\MediaPath::browserUrl($rel) ?? '—'));

    return 0;
})->purpose('بررسی symlink، APP_URL و یک نمونه تصویر کاتالوگ');