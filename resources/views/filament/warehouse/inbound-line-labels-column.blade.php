@php
    /** @var \App\Models\WarehouseInboundLine $record */
    /** @var list<array{role: string, applicable: bool, expected: int, actual: int, complete: bool, label: string}> $halves */
@endphp

<div class="flex min-w-[11rem] flex-col gap-2">
    @foreach ($halves as $status)
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200/80 bg-gray-50/80 px-2.5 py-1.5 dark:border-gray-700 dark:bg-gray-800/40">
            <div class="text-xs leading-tight">
                <span class="font-medium text-gray-800 dark:text-gray-200">{{ $status['label'] }}</span>
                <span class="mr-1 tabular-nums text-gray-500 dark:text-gray-400">({{ $status['actual'] }}/{{ $status['expected'] }})</span>
            </div>

            @if ($status['complete'])
                <button
                    type="button"
                    wire:click="downloadLineHalfLabels({{ $record->id }}, @js($status['role']))"
                    wire:loading.attr="disabled"
                    wire:target="downloadLineHalfLabels"
                    class="inline-flex items-center gap-1 rounded-md bg-success-600 px-2 py-1 text-[11px] font-medium text-white hover:bg-success-500"
                >
                    <x-filament::icon icon="heroicon-o-arrow-down-tray" class="h-3.5 w-3.5" />
                    دانلود
                </button>
            @else
                <button
                    type="button"
                    wire:click="produceLineHalfLabels({{ $record->id }}, @js($status['role']))"
                    wire:loading.attr="disabled"
                    wire:target="produceLineHalfLabels"
                    class="inline-flex items-center gap-1 rounded-md bg-primary-600 px-2 py-1 text-[11px] font-medium text-white hover:bg-primary-500"
                >
                    <x-filament::icon icon="heroicon-o-qr-code" class="h-3.5 w-3.5" />
                    تولید بارکد
                </button>
            @endif
        </div>
    @endforeach
</div>