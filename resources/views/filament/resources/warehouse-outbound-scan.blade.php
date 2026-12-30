<x-filament-panels::page>
    <div class="mb-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 space-y-1 text-sm">
        <p>حواله: <strong class="font-mono">{{ $record->receipt_number }}</strong></p>
        <p>انبار: <strong>{{ $record->warehouse->name }}</strong></p>
        @if (filled($record->destination))
            <p>مقصد: <strong>{{ $record->destination }}</strong></p>
        @endif
        <p class="text-gray-600 dark:text-gray-300">
            @if ($record->lines_planned)
                این حواله برنامه دارد. فقط کالاهای نوشته‌شده و تا سقف تعداد اسکن می‌شوند. پایان با کسری مجاز است.
            @else
                برنامه از قبل لازم نیست. هر کارتن اسکن‌شده خودش ردیف حواله را می‌سازد.
            @endif
        </p>
    </div>

    @include('filament.components.barcode-camera-scanner', [
        'wireModel' => 'serial',
        'afterScan' => 'submitScan',
        'label' => 'اسکن خروج با دوربین',
    ])

    <form wire:submit="submitScan" class="space-y-4 max-w-xl mt-4">
        <input
            type="text"
            wire:model="serial"
            autofocus
            class="fi-input block w-full rounded-lg border-gray-300 font-mono text-lg"
            placeholder="اسکن بارکد کارتن..."
        />
        <x-filament::button type="submit">ثبت روی حواله</x-filament::button>
    </form>

    @if ($lastMessage)
        <div class="mt-4 rounded-lg p-3 text-sm {{ $lastOk ? 'bg-green-50 text-green-900' : 'bg-red-50 text-red-900' }}">
            {{ $lastMessage }}
        </div>
    @endif

    @if ($lastScan)
        <div class="mt-4 grid gap-4 lg:grid-cols-2 rounded-xl bg-white p-4 ring-1 ring-green-200 dark:bg-gray-900">
            <div class="text-sm space-y-1">
                <p class="font-bold text-lg">{{ $lastScan['description'] ?? '—' }}</p>
                <p><span class="text-gray-500">کد:</span> <span class="font-mono">{{ $lastScan['product_code'] }}</span></p>
                <p><span class="text-gray-500">سریال:</span> <span class="font-mono">{{ $lastScan['serial'] }}</span></p>
                <p><span class="text-gray-500">کارتن:</span> {{ $lastScan['half_role'] }}</p>
                <p><span class="text-gray-500">انبار:</span> {{ $lastScan['warehouse'] }}</p>
                <p><span class="text-gray-500">وضعیت:</span> {{ $lastScan['status_fa'] ?? $lastScan['status'] }}</p>
            </div>
            <div>
                @include('filament.warehouse.carton-timeline', ['events' => array_slice($lastScan['events'] ?? [], 0, 4)])
            </div>
        </div>
    @endif

    <div class="mt-6">
        <h3 class="font-semibold mb-2">پیشرفت خطوط</h3>
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b">
                    <th class="text-right p-2">کد</th>
                    <th class="text-right p-2">شرح</th>
                    <th class="text-right p-2">باید</th>
                    <th class="text-right p-2">اسکن</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($record->lines as $line)
                    <tr class="border-b">
                        <td class="p-2 font-mono">{{ $line->product_code }}</td>
                        <td class="p-2">{{ $line->description ?: '—' }}</td>
                        <td class="p-2">{{ $line->quantity_expected }}</td>
                        <td class="p-2">{{ $line->quantity_scanned }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="p-2 text-gray-500" colspan="4">هنوز کارتنی اسکن نشده است.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        <h3 class="font-semibold mb-2">کارتن‌های اسکن‌شده</h3>
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b">
                    <th class="text-right p-2">سریال</th>
                    <th class="text-right p-2">کد</th>
                    <th class="text-right p-2">نوع</th>
                    <th class="text-right p-2"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($record->cartonUnits as $unit)
                    <tr class="border-b">
                        <td class="p-2 font-mono">{{ $unit->serial }}</td>
                        <td class="p-2 font-mono">{{ $unit->product_code }}</td>
                        <td class="p-2">{{ $unit->half_role?->labelFa() }}</td>
                        <td class="p-2">
                            <button type="button" class="text-danger-600 text-xs" wire:click="removeScan('{{ $unit->serial }}')" wire:confirm="این کارتن از حواله برداشته شود؟">
                                برداشتن
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="p-2 text-gray-500" colspan="4">کارتنی اسکن نشده است.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6 max-w-xl space-y-3 rounded-xl bg-white p-4 ring-1 ring-gray-950/5 dark:bg-gray-900">
        <h3 class="font-semibold">پایان و صدور حواله</h3>
        <p class="text-sm text-gray-600 dark:text-gray-300">با پایان، کارتن‌های اسکن‌شده از موجودی کم می‌شوند و حواله برای راننده قابل چاپ است.</p>
        <label class="block text-sm">نام راننده
            <input type="text" wire:model="driverName" class="fi-input mt-1 block w-full rounded-lg border-gray-300" />
        </label>
        <label class="block text-sm">شماره ماشین
            <input type="text" wire:model="vehiclePlate" class="fi-input mt-1 block w-full rounded-lg border-gray-300" />
        </label>
        <x-filament::button type="button" color="success" wire:click="finishReceipt" wire:confirm="حواله صادر شود و موجودی کم شود؟">
            پایان و صدور حواله
        </x-filament::button>
    </div>
</x-filament-panels::page>
