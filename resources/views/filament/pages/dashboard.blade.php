<x-filament-panels::page>
    <div class="space-y-6">
        <div class="barbin-dashboard-hero">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-amber-800/80 dark:text-amber-200/80">خوش آمدید</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">مرکز کنترل Barbin</h1>
                    <p class="mt-2 max-w-xl text-sm text-gray-600 dark:text-gray-300">
                        فروش، موجودی، انبار و بارکد — همه در یک پنل سریع و موبایلی.
                    </p>
                </div>
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/70 shadow-inner ring-1 ring-amber-500/20 dark:bg-gray-900/60">
                    <x-filament::icon icon="heroicon-o-sparkles" class="h-8 w-8 text-amber-500" />
                </div>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ \App\Filament\Pages\WarehouseCartonScanPage::getUrl() }}" class="barbin-quick-link">
                <x-filament::icon icon="heroicon-o-qr-code" class="h-6 w-6 text-amber-600" />
                اسکن کارتن / تایم‌لاین
            </a>
            <a href="{{ \App\Filament\Resources\WarehouseResource::getUrl() }}" class="barbin-quick-link">
                <x-filament::icon icon="heroicon-o-building-storefront" class="h-6 w-6 text-sky-600" />
                مدیریت انبارها
            </a>
            <a href="{{ \App\Filament\Resources\InventoryImportBatchResource::getUrl() }}" class="barbin-quick-link">
                <x-filament::icon icon="heroicon-o-archive-box" class="h-6 w-6 text-emerald-600" />
                بارگذاری موجودی
            </a>
            <a href="{{ \App\Filament\Pages\WarehouseAnalyticsPage::getUrl() }}" class="barbin-quick-link">
                <x-filament::icon icon="heroicon-o-chart-bar" class="h-6 w-6 text-violet-600" />
                تحلیل انبار
            </a>
        </div>

        <x-filament-widgets::widgets
            :columns="$this->getColumns()"
            :data="$this->getWidgetData()"
            :widgets="$this->getVisibleWidgets()"
        />
    </div>
</x-filament-panels::page>