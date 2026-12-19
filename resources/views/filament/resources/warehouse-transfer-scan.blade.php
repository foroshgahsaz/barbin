<x-filament-panels::page>
    <div class="mb-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
        <p class="text-sm text-gray-600 dark:text-gray-300">
            حواله: <strong>{{ $record->receipt_number }}</strong>
            — از <strong>{{ $record->fromWarehouse->name }}</strong>
            به <strong>{{ $record->toWarehouse->name }}</strong>
        </p>
    </div>

    @include('filament.components.barcode-camera-scanner', [
        'wireModel' => 'serial',
        'afterScan' => 'submitScan',
        'label' => 'اسکن انتقال با دوربین',
    ])

    <form wire:submit="submitScan" class="space-y-4 max-w-xl mt-4">
        <input
            type="text"
            wire:model="serial"
            autofocus
            class="fi-input block w-full rounded-lg border-gray-300 font-mono text-lg"
            placeholder="اسکن بارکد کارتن..."
        />
        <x-filament::button type="submit">ثبت انتقال</x-filament::button>
    </form>

    @if ($lastMessage)
        <div class="mt-4 rounded-lg p-3 text-sm {{ $lastOk ? 'bg-green-50 text-green-900' : 'bg-red-50 text-red-900' }}">
            {{ $lastMessage }}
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