@php
    /** @var \App\Models\WarehouseInboundLine $record */
    /** @var list<array{role: string, applicable: bool, expected: int, actual: int, complete: bool, label: string}> $halves */
@endphp

<div class="barbin-inbound-labels flex min-w-[13rem] flex-col gap-4 py-1">
    @foreach ($halves as $status)
        <div @class([
            'flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between',
            'pt-1' => ! $loop->first,
        ])>
            <div class="text-xs leading-snug text-gray-600 dark:text-gray-300">
                <span class="block font-semibold text-gray-900 dark:text-gray-100">{{ $status['label'] }}</span>
                <span class="tabular-nums text-gray-500 dark:text-gray-400">{{ $status['actual'] }} / {{ $status['expected'] }} سریال</span>
            </div>

            @if ($status['complete'])
                <x-filament::button
                    type="button"
                    color="success"
                    size="sm"
                    icon="heroicon-o-arrow-down-tray"
                    class="barbin-inbound-label-btn shrink-0 shadow-sm"
                    wire:click="downloadLineHalfLabels({{ $record->id }}, '{{ $status['role'] }}')"
                    wire:loading.attr="disabled"
                    wire:target="downloadLineHalfLabels"
                >
                    دانلود PDF بارکد
                </x-filament::button>
            @else
                <x-filament::button
                    type="button"
                    color="warning"
                    size="sm"
                    icon="heroicon-o-qr-code"
                    class="barbin-inbound-label-btn shrink-0 shadow-sm"
                    wire:click="produceLineHalfLabels({{ $record->id }}, '{{ $status['role'] }}')"
                    wire:loading.attr="disabled"
                    wire:target="produceLineHalfLabels"
                >
                    تولید بارکد
                </x-filament::button>
            @endif
        </div>
    @endforeach
</div>