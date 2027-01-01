<?php

namespace App\Providers;

use App\Models\SalesFile;
use App\Policies\SalesFilePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app()->setLocale(config('app.locale', 'fa'));

        foreach ([
            storage_path('app'),
            storage_path('app/private'),
            storage_path('framework/cache'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
        ] as $path) {
            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
                @chmod($path, 0775);
            }
        }

        \App\Support\LoggingPaths::ensureWritableTree();

        try {
            \App\Support\StoragePaths::touchStorageTree();
        } catch (\Throwable $e) {
            report($e);
        }

        // MySQL/MariaDB با utf8mb4: ایندکس unique روی varchar(255) از 1000 بایت عبور می‌کند.
        Schema::defaultStringLength(191);

        $forwardedProto = request()->header('X-Forwarded-Proto');
        $shouldUseHttps = config('app.env') === 'production'
            || str_starts_with((string) config('app.url'), 'https://')
            || request()->secure()
            || $forwardedProto === 'https';

        if ($shouldUseHttps) {
            URL::forceScheme('https');
        }

        Gate::policy(SalesFile::class, SalesFilePolicy::class);

        try {
            if (Schema::hasTable('system_settings')) {
                \App\Services\Messengers\MessengerPdfSettings::applyRuntimeConfig();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
