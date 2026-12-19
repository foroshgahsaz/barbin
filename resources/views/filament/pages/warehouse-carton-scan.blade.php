<x-filament-panels::page>
    <div class="space-y-6">
        <div class="overflow-hidden rounded-2xl border border-amber-500/25 bg-gradient-to-l from-amber-500/15 via-orange-500/5 to-emerald-500/10 px-6 py-5 shadow-sm dark:from-amber-600/20 dark:via-transparent dark:to-emerald-900/20">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-gray-900 dark:text-white">ردیابی کارتن با بارکد</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                        سریال روی کارتن را اسکن یا وارد کنید؛ مشخصات محصول، انبار فعلی و مسیر گرافیکی از ورود تا خروج نمایش داده می‌شود.
                    </p>
                </div>
                <div class="hidden sm:flex h-12 w-12 items-center justify-center rounded-2xl bg-white/60 shadow-inner ring-1 ring-amber-500/20 dark:bg-gray-900/50">
                    <x-filament::icon icon="heroicon-o-qr-code" class="h-7 w-7 text-amber-600 dark:text-amber-400" />
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            @include('filament.components.barcode-camera-scanner', [
                'wireModel' => 'data.serial',
                'afterScan' => 'lookup',
                'label' => 'اسکن بارکد کارتن با دوربین',
            ])

            <form wire:submit="lookup" class="mt-4 flex flex-col gap-4 lg:flex-row lg:items-end">
                <div class="flex-1 min-w-0">
                    {{ $this->form }}
                </div>
                <x-filament::button type="submit" icon="heroicon-o-magnifying-glass" size="lg" class="shrink-0">
                    نمایش کارتن
                </x-filament::button>
            </form>

            <div wire:loading wire:target="lookup" class="mt-3 flex items-center gap-2 text-sm text-amber-700 dark:text-amber-400">
                <x-filament::loading-indicator class="h-4 w-4" />
                در حال جستجو...
            </div>
        </div>

        @if ($error)
            <div class="flex items-start gap-3 rounded-2xl border border-danger-500/30 bg-danger-50 px-4 py-3 text-sm text-danger-800 dark:bg-danger-500/10 dark:text-danger-200">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0" />
                <span>{{ $error }}</span>
            </div>
        @endif

        @if ($result)
            @include('filament.warehouse.carton-detail-grid', ['result' => $result])

            @can('warehouse.warranty')
                @if (($result['status'] ?? '') === 'shipped' && empty($result['warranty_code']))
                    <div class="rounded-2xl border border-amber-500/30 bg-amber-50/50 p-5 dark:bg-amber-950/20">
                        <p class="mb-3 text-sm font-medium text-gray-800 dark:text-gray-200">فعال‌سازی گارانتی پس از خروج</p>
                        <div class="flex flex-wrap items-end gap-3">
                            <div class="min-w-[200px] flex-1">
                                <label class="mb-1 block text-xs text-gray-500">موبایل مشتری (اختیاری)</label>
                                <input type="text" wire:model="warrantyMobile" class="fi-input block w-full rounded-lg border-gray-300 font-mono dark:border-gray-600" dir="ltr" />
                            </div>
                            <x-filament::button type="button" wire:click="activateWarranty" color="warning" icon="heroicon-o-shield-check">
                                فعال‌سازی گارانتی
                            </x-filament::button>
                        </div>
                    </div>
                @endif
            @endcan
        @elseif (! $error)
            <div class="rounded-2xl border border-dashed border-gray-300 px-6 py-16 text-center dark:border-gray-600">
                <x-filament::icon icon="heroicon-o-archive-box" class="mx-auto h-12 w-12 text-gray-300 dark:text-gray-600" />
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">سریال را وارد کنید تا جزئیات کارتن و مسیر آن اینجا نمایش داده شود.</p>
            </div>
        @endif
    </div>
</x-filament-panels::page>