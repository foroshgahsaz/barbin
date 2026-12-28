<x-filament-panels::page>
    <div class="barbin-carton-scan space-y-6">
        <div class="barbin-carton-scan__hero overflow-hidden rounded-3xl border border-amber-400/20 bg-gradient-to-br from-amber-500/20 via-orange-400/5 to-emerald-400/15 px-6 py-6 shadow-lg shadow-amber-500/10 dark:from-amber-600/25 dark:via-gray-900 dark:to-emerald-950/30">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-widest text-amber-800/80 dark:text-amber-300/90">بارکد انبار</p>
                    <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900 dark:text-white">ردیابی زنده کارتن</h2>
                    <p class="mt-2 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
                        سریال را اسکن یا وارد کنید؛ وضعیت، انبار، محتوا و مسیر گرافیکی از ورود تا خروج نمایش داده می‌شود.
                    </p>
                </div>
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/70 shadow-inner ring-1 ring-amber-400/30 backdrop-blur dark:bg-gray-900/60">
                    <x-filament::icon icon="heroicon-o-qr-code" class="h-9 w-9 text-amber-600 dark:text-amber-400" />
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white/90 p-5 shadow-sm ring-1 ring-gray-200/80 backdrop-blur dark:bg-gray-900/90 dark:ring-white/10">
            <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50/50 p-4 dark:border-gray-700 dark:bg-gray-800/30">
                @include('filament.components.barcode-camera-scanner', [
                    'wireModel' => 'data.serial',
                    'afterScan' => 'lookup',
                    'label' => 'اسکن با دوربین موبایل',
                ])
            </div>

            <form wire:submit="lookup" class="mt-5 flex flex-col gap-4 lg:flex-row lg:items-end">
                <div class="relative flex-1 min-w-0">
                    {{ $this->form }}
                </div>
                <x-filament::button type="submit" icon="heroicon-o-magnifying-glass" size="lg" class="shrink-0 shadow-md shadow-amber-500/20">
                    نمایش کارتن
                </x-filament::button>
            </form>

            <div wire:loading wire:target="lookup" class="mt-4 flex items-center gap-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                <x-filament::loading-indicator class="h-4 w-4" />
                در حال بارگذاری اطلاعات کارتن...
            </div>
        </div>

        @if ($error)
            <div class="flex items-start gap-3 rounded-2xl border border-danger-500/30 bg-danger-50 px-4 py-3 text-sm text-danger-800 dark:bg-danger-500/10 dark:text-danger-200">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0" />
                <span>{{ $error }}</span>
            </div>
        @endif

        @if ($result)
            <div class="barbin-carton-scan__result animate-[fadeIn_.45s_ease-out] space-y-5">
                <div class="flex items-center gap-2 text-sm text-emerald-700 dark:text-emerald-300">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                    </span>
                    کارتن پیدا شد — جزئیات زیر به‌روز است.
                </div>
                @include('filament.warehouse.carton-detail-grid', ['result' => $result])

                @can('warehouse.warranty')
                    @if (($result['status'] ?? '') === 'shipped' && empty($result['warranty_code']))
                        <div class="rounded-2xl border border-amber-500/30 bg-gradient-to-l from-amber-50 to-white p-5 dark:from-amber-950/30 dark:to-gray-900">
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
            </div>
        @elseif (! $error)
            <div class="rounded-3xl border border-dashed border-gray-300/80 bg-gradient-to-b from-white to-gray-50 px-6 py-20 text-center dark:border-gray-600 dark:from-gray-900 dark:to-gray-950">
                <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-3xl bg-amber-500/10 ring-1 ring-amber-500/20">
                    <x-filament::icon icon="heroicon-o-archive-box" class="h-10 w-10 text-amber-500/70" />
                </div>
                <p class="mt-4 text-base font-medium text-gray-700 dark:text-gray-300">منتظر اسکن یا وارد کردن سریال</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">نتیجه با کارت محصول، بارکد و تایم‌لاین اینجا نمایش داده می‌شود.</p>
            </div>
        @endif
    </div>
</x-filament-panels::page>