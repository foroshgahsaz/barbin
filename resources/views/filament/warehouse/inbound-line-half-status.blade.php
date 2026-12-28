@php
    /** @var \App\Models\WarehouseInboundLine $record */
    /** @var array{role: string, applicable: bool, expected: int, actual: int, complete: bool, label: string} $status */
@endphp

@if (! $status['applicable'])
    <span class="text-gray-400">—</span>
@else
    <div class="flex flex-wrap items-center gap-1.5">
        <span class="tabular-nums">{{ $status['actual'] }} / {{ $status['expected'] }}</span>

        @if ($status['complete'])
            <button
                type="button"
                title="دانلود PDF {{ $status['label'] }} (بدون تولید مجدد سریال)"
                wire:click="downloadLineHalfLabels({{ $record->id }}, '{{ $status['role'] }}')"
                wire:loading.attr="disabled"
                wire:target="downloadLineHalfLabels"
                class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-success-600 hover:bg-success-50 dark:text-success-400 dark:hover:bg-success-500/10"
            >
                <x-filament::icon icon="heroicon-o-arrow-down-tray" class="h-4 w-4" />
            </button>
        @else
            <button
                type="button"
                title="تولید سریال و PDF {{ $status['label'] }}"
                wire:click="produceLineHalfLabels({{ $record->id }}, '{{ $status['role'] }}')"
                wire:loading.attr="disabled"
                wire:target="produceLineHalfLabels"
                class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-500/10"
            >
                <x-filament::icon icon="heroicon-o-printer" class="h-4 w-4" />
            </button>
        @endif
    </div>
@endif