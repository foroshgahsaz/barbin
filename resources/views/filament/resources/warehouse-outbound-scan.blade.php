<x-filament-panels::page>
    <div class="mb-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 space-y-1 text-sm">
        <p>حواله: <strong class="font-mono">{{ $record->receipt_number }}</strong></p>
        <p>انبار: <strong>{{ $record->warehouse->name }}</strong></p>
        @if (filled($record->destination))
            <p>مقصد: <strong>{{ $record->destination }}</strong></p>
        @endif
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
        <x-filament::button type="submit">ثبت خروج</x-filament::button>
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
                @include('filament.warehouse.carton-timeline', ['events' => array_slice($lastScan['events'] ?? [], -4)])
            </div>
        </div>
    @endif

    <div class="mt-6">
        <h3 class="font-semibold mb-2">پیشرفت خطوط</h3>
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b">
                    <th class="text-right p-2">کد</th>
                    <th class="text-right p-2">باید</th>
                    <th class="text-right p-2">اسکن</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($record->lines as $line)
                    <tr class="border-b">
                        <td class="p-2 font-mono">{{ $line->product_code }}</td>
                        <td class="p-2">{{ $line->quantity_expected }}</td>
                        <td class="p-2">{{ $line->quantity_scanned }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament-panels::page>