@php
    $statusBadge = function (?string $status): array {
        return match ($status) {
            'in_stock' => ['label' => 'در انبار', 'class' => 'bg-emerald-500/15 text-emerald-800 ring-emerald-500/25 dark:text-emerald-300'],
            'shipped' => ['label' => 'خارج شده', 'class' => 'bg-rose-500/15 text-rose-800 ring-rose-500/25 dark:text-rose-300'],
            'void' => ['label' => 'باطل', 'class' => 'bg-gray-500/15 text-gray-700 ring-gray-500/25 dark:text-gray-300'],
            default => ['label' => $status ?? '—', 'class' => 'bg-amber-500/15 text-amber-800 ring-amber-500/25'],
        };
    };
@endphp

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- هدر --}}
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

        {{-- اسکن --}}
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <form wire:submit="lookup" class="flex flex-col gap-4 lg:flex-row lg:items-end">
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
            @php
                $badge = $statusBadge($result['status'] ?? null);
                $badge['label'] = $result['status_fa'] ?? $badge['label'];
            @endphp

            <div class="grid gap-6 xl:grid-cols-12">
                {{-- کارت محصول --}}
                <div class="xl:col-span-5 space-y-4">
                    <div class="overflow-hidden rounded-2xl bg-white shadow-md ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        @if (! empty($result['barcode_data_uri']))
                            <div class="bg-gradient-to-b from-gray-50 to-white px-6 pt-6 pb-2 text-center dark:from-gray-800 dark:to-gray-900">
                                <img src="{{ $result['barcode_data_uri'] }}" alt="" class="mx-auto max-h-10 w-[88%] object-contain" />
                                <p class="mt-2 font-mono text-xs tracking-wider text-gray-500 dark:text-gray-400 ltr:text-left" dir="ltr">{{ $result['serial'] }}</p>
                            </div>
                        @endif

                        <div class="space-y-4 p-6 pt-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                                <span class="rounded-lg bg-gray-100 px-2.5 py-1 font-mono text-sm text-gray-800 dark:bg-gray-800 dark:text-gray-100">
                                    {{ $result['product_code'] }}
                                </span>
                            </div>

                            <h3 class="text-xl font-bold leading-snug text-gray-900 dark:text-white">
                                {{ $result['description'] ?? 'بدون شرح' }}
                            </h3>

                            <dl class="grid grid-cols-2 gap-3 text-sm">
                                <div class="rounded-xl bg-amber-500/10 p-3 ring-1 ring-amber-500/15 dark:bg-amber-500/5">
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">نوع کارتن</dt>
                                    <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ $result['half_role'] }}</dd>
                                </div>
                                <div class="rounded-xl bg-sky-500/10 p-3 ring-1 ring-sky-500/15 dark:bg-sky-500/5">
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">انبار فعلی</dt>
                                    <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ $result['warehouse'] }}</dd>
                                </div>
                                <div class="col-span-2 rounded-xl bg-gray-50 p-3 ring-1 ring-gray-200/80 dark:bg-gray-800/50 dark:ring-gray-700">
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">ورود به انبار</dt>
                                    <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                                        {{ $result['received_at'] }}
                                        @if (! empty($result['inbound_receipt']))
                                            <span class="mr-1 font-mono text-xs text-gray-500">· {{ $result['inbound_receipt'] }}</span>
                                        @endif
                                    </dd>
                                </div>
                                @if (! empty($result['shipped_at']) && $result['shipped_at'] !== '—')
                                    <div class="col-span-2 rounded-xl bg-rose-500/10 p-3 ring-1 ring-rose-500/15">
                                        <dt class="text-xs text-rose-700/80 dark:text-rose-300/80">خروج</dt>
                                        <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                                            {{ $result['shipped_at'] }}
                                            @if (! empty($result['outbound_receipt']))
                                                <span class="font-mono text-xs">· {{ $result['outbound_receipt'] }}</span>
                                            @endif
                                        </dd>
                                        @if (! empty($result['outbound_destination']))
                                            <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">مقصد: {{ $result['outbound_destination'] }}</p>
                                        @endif
                                    </div>
                                @endif
                                @if (! empty($result['warranty_code']))
                                    <div class="col-span-2 rounded-xl bg-violet-500/10 p-3 ring-1 ring-violet-500/20">
                                        <dt class="text-xs text-violet-700 dark:text-violet-300">گارانتی فعال</dt>
                                        <dd class="mt-1 font-mono font-semibold text-violet-900 dark:text-violet-100">{{ $result['warranty_code'] }}</dd>
                                        <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">{{ $result['warranty_activated_at'] }}</p>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    </div>
                </div>

                {{-- تایم‌لاین --}}
                <div class="xl:col-span-7">
                    <div class="h-full rounded-2xl bg-white p-5 shadow-md ring-1 ring-amber-500/15 dark:bg-gray-900 dark:ring-amber-500/25">
                        @include('filament.warehouse.carton-timeline', ['events' => $result['events'] ?? []])
                    </div>
                </div>
            </div>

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