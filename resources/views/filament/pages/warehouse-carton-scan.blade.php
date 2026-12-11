<x-filament-panels::page>
    <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
        بارکد روی کارتن را اسکن کنید — نام محصول، انبار فعلی و خط زمانی ورود / انتقال / خروج نمایش داده می‌شود.
    </p>

    <form wire:submit="lookup" class="max-w-xl space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit">نمایش کارتن و تایم‌لاین</x-filament::button>
    </form>

    @if ($error)
        <div class="mt-4 text-red-600">{{ $error }}</div>
    @endif

    @if ($result)
        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-amber-200/60 dark:bg-gray-900 space-y-2 text-sm">
                <p class="text-lg font-bold text-amber-700 dark:text-amber-400">{{ $result['description'] ?? '—' }}</p>
                <div><strong>کد:</strong> <span class="font-mono">{{ $result['product_code'] }}</span></div>
                <div><strong>سریال:</strong> <span class="font-mono text-base">{{ $result['serial'] }}</span></div>
                <div><strong>نوع کارتن:</strong> {{ $result['half_role'] }}</div>
                <div><strong>انبار فعلی:</strong> {{ $result['warehouse'] }}</div>
                <div><strong>وضعیت:</strong> {{ $result['status_fa'] ?? $result['status'] }}</div>
                <div><strong>ورود:</strong> {{ $result['received_at'] }}
                    @if (! empty($result['inbound_receipt']))
                        ({{ $result['inbound_receipt'] }})
                    @endif
                </div>
                @if (! empty($result['shipped_at']) && $result['shipped_at'] !== '—')
                    <div><strong>خروج:</strong> {{ $result['shipped_at'] }}
                        @if (! empty($result['outbound_receipt']))
                            — {{ $result['outbound_receipt'] }}
                        @endif
                    </div>
                @endif
                @if (! empty($result['outbound_destination']))
                    <div><strong>مقصد خروج:</strong> {{ $result['outbound_destination'] }}</div>
                @endif
                @if (! empty($result['warranty_code']))
                    <div><strong>گارانتی:</strong> <span class="font-mono">{{ $result['warranty_code'] }}</span> ({{ $result['warranty_activated_at'] }})</div>
                @endif
            </div>

            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-700">
                @include('filament.warehouse.carton-timeline', ['events' => $result['events'] ?? []])
            </div>
        </div>

        @can('warehouse.warranty')
            @if (($result['status'] ?? '') === 'shipped' && empty($result['warranty_code']))
                <div class="mt-4 flex flex-wrap items-end gap-3 border-t pt-4">
                    <div>
                        <label class="text-xs text-gray-500">موبایل مشتری (اختیاری)</label>
                        <input type="text" wire:model="warrantyMobile" class="fi-input block rounded-lg border-gray-300 font-mono" />
                    </div>
                    <x-filament::button type="button" wire:click="activateWarranty" color="warning">
                        فعال‌سازی گارانتی
                    </x-filament::button>
                </div>
            @endif
        @endcan
    @endif
</x-filament-panels::page>