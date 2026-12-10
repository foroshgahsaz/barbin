<x-filament-panels::page>
    <form wire:submit="lookup" class="max-w-xl space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit">نمایش اطلاعات</x-filament::button>
    </form>

    @if ($error)
        <div class="mt-4 text-red-600">{{ $error }}</div>
    @endif

    @if ($result)
        <div class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 space-y-2 text-sm">
            <div><strong>سریال:</strong> <span class="font-mono">{{ $result['serial'] }}</span></div>
            <div><strong>کد کالا:</strong> {{ $result['product_code'] }}</div>
            <div><strong>نوع کارتن:</strong> {{ $result['half_role'] }}</div>
            <div><strong>شرح:</strong> {{ $result['description'] }}</div>
            <div><strong>انبار:</strong> {{ $result['warehouse'] }}</div>
            <div><strong>وضعیت:</strong> {{ $result['status'] }}</div>
            @if (! empty($result['warranty_code']))
                <div><strong>گارانتی:</strong> <span class="font-mono">{{ $result['warranty_code'] }}</span> ({{ $result['warranty_activated_at'] }})</div>
            @endif
            <div><strong>ورود:</strong> {{ $result['received_at'] }}</div>
            @if ($result['shipped_at'])
                <div><strong>خروج:</strong> {{ $result['shipped_at'] }}</div>
            @endif
            @if (! empty($result['events']))
                <h4 class="font-semibold pt-2">تاریخچه</h4>
                <ul class="list-disc pr-5">
                    @foreach ($result['events'] as $event)
                        <li>
                            {{ $event['type'] }} — {{ $event['at'] }} {{ $event['user'] ? '(' . $event['user'] . ')' : '' }}
                            @if (! empty($event['meta']['from_warehouse']) && ! empty($event['meta']['to_warehouse']))
                                ({{ $event['meta']['from_warehouse'] }} → {{ $event['meta']['to_warehouse'] }})
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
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