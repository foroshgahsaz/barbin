@php
    /** @var \App\Models\WarehouseInboundLine $record */
    /** @var list<array{role: string, applicable: bool, expected: int, actual: int, printed: int, complete: bool, print_complete: bool, label: string}> $halves */
@endphp

<div class="barbin-inbound-labels flex min-w-[13rem] flex-col gap-5 py-2">
    @foreach ($halves as $status)
        <div @class([
            'flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between',
            'pt-1' => ! $loop->first,
        ])>
            <div class="text-xs leading-snug text-gray-600 dark:text-gray-300">
                <span class="block font-semibold text-gray-900 dark:text-gray-100">{{ $status['label'] }}</span>
                <span class="tabular-nums text-gray-500 dark:text-gray-400">
                    تولید: {{ $status['actual'] }} / {{ $status['expected'] }} سریال
                </span>
                @if ($status['actual'] > 0)
                    <span @class([
                        'block tabular-nums',
                        'font-medium text-emerald-700 dark:text-emerald-400' => $status['print_complete'],
                        'text-amber-700 dark:text-amber-400' => ! $status['print_complete'] && ($status['printed'] ?? 0) > 0,
                        'text-gray-500 dark:text-gray-400' => ($status['printed'] ?? 0) === 0,
                    ])>
                        چاپ Zebra: {{ $status['printed'] ?? 0 }} / {{ $status['expected'] }}
                        @if ($status['print_complete'] ?? false)
                            <span class="text-[10px]">(کامل)</span>
                        @endif
                    </span>
                @endif
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                @if ($status['complete'])
                    @if ($status['print_complete'] ?? false)
                        <x-filament::button
                            type="button"
                            color="primary"
                            size="sm"
                            icon="heroicon-o-arrow-path"
                            class="barbin-inbound-label-btn shrink-0 shadow-sm"
                            wire:click="zebraPrintLineHalfLabels({{ $record->id }}, '{{ $status['role'] }}', true)"
                            wire:loading.attr="disabled"
                            wire:target="zebraPrintLineHalfLabels"
                        >
                            چاپ مجدد
                        </x-filament::button>
                    @else
                        <x-filament::button
                            type="button"
                            color="primary"
                            size="sm"
                            icon="heroicon-o-printer"
                            class="barbin-inbound-label-btn shrink-0 shadow-sm"
                            wire:click="zebraPrintLineHalfLabels({{ $record->id }}, '{{ $status['role'] }}')"
                            wire:loading.attr="disabled"
                            wire:target="zebraPrintLineHalfLabels"
                        >
                            @if (($status['printed'] ?? 0) > 0)
                                ادامه چاپ
                            @else
                                چاپ Zebra
                            @endif
                        </x-filament::button>
                        @if (($status['printed'] ?? 0) > 0)
                            <x-filament::button
                                type="button"
                                color="gray"
                                size="sm"
                                icon="heroicon-o-arrow-path"
                                class="barbin-inbound-label-btn shrink-0 shadow-sm"
                                wire:click="zebraPrintLineHalfLabels({{ $record->id }}, '{{ $status['role'] }}', true)"
                                wire:loading.attr="disabled"
                                wire:target="zebraPrintLineHalfLabels"
                            >
                                چاپ مجدد
                            </x-filament::button>
                        @endif
                    @endif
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
                        PDF A4
                    </x-filament::button>
                @else
                    <x-filament::button
                        type="button"
                        color="primary"
                        size="sm"
                        icon="heroicon-o-printer"
                        class="barbin-inbound-label-btn shrink-0 shadow-sm"
                        wire:click="zebraPrintLineHalfLabels({{ $record->id }}, '{{ $status['role'] }}')"
                        wire:loading.attr="disabled"
                        wire:target="zebraPrintLineHalfLabels"
                    >
                        چاپ Zebra
                    </x-filament::button>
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
                        تولید + PDF
                    </x-filament::button>
                @endif
            </div>
        </div>
    @endforeach
</div>