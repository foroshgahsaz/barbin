@php
    /** @var array<int, array{type: string, type_key?: string, at: string, user: ?string, meta: ?array}> $events */
    $eventStyle = function (string $key): array {
        return match ($key) {
            'received' => ['icon' => 'heroicon-o-arrow-down-tray', 'ring' => 'ring-emerald-500/30', 'bg' => 'bg-emerald-500', 'card' => 'from-emerald-50/90 to-white dark:from-emerald-950/40 dark:to-gray-900', 'text' => 'text-emerald-800 dark:text-emerald-300'],
            'transferred' => ['icon' => 'heroicon-o-arrows-right-left', 'ring' => 'ring-sky-500/30', 'bg' => 'bg-sky-500', 'card' => 'from-sky-50/90 to-white dark:from-sky-950/40 dark:to-gray-900', 'text' => 'text-sky-800 dark:text-sky-300'],
            'outbound_reserved' => ['icon' => 'heroicon-o-clipboard-document-check', 'ring' => 'ring-amber-500/30', 'bg' => 'bg-amber-500', 'card' => 'from-amber-50/90 to-white dark:from-amber-950/40 dark:to-gray-900', 'text' => 'text-amber-800 dark:text-amber-300'],
            'shipped' => ['icon' => 'heroicon-o-truck', 'ring' => 'ring-rose-500/30', 'bg' => 'bg-rose-500', 'card' => 'from-rose-50/90 to-white dark:from-rose-950/40 dark:to-gray-900', 'text' => 'text-rose-800 dark:text-rose-300'],
            'warranty_activated' => ['icon' => 'heroicon-o-shield-check', 'ring' => 'ring-violet-500/30', 'bg' => 'bg-violet-500', 'card' => 'from-violet-50/90 to-white dark:from-violet-950/40 dark:to-gray-900', 'text' => 'text-violet-800 dark:text-violet-300'],
            default => ['icon' => 'heroicon-o-clock', 'ring' => 'ring-amber-500/30', 'bg' => 'bg-amber-500', 'card' => 'from-amber-50/90 to-white dark:from-amber-950/40 dark:to-gray-900', 'text' => 'text-amber-800 dark:text-amber-300'],
        };
    };
@endphp

<div class="relative h-full">
    <div class="flex items-center gap-2 mb-5">
        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-400">
            <x-filament::icon icon="heroicon-o-map" class="h-5 w-5" />
        </span>
        <div>
            <h4 class="text-base font-bold text-gray-900 dark:text-white">مسیر کارتن</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400">از ورود تا آخرین رویداد</p>
        </div>
    </div>

    @if (empty($events))
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-600 px-4 py-10 text-center text-sm text-gray-500">
            هنوز رویدادی برای این سریال ثبت نشده است.
        </div>
    @else
        <ol class="relative mr-4 space-y-0">
            @foreach ($events as $index => $event)
                @php
                    $key = $event['type_key'] ?? 'default';
                    $style = $eventStyle($key);
                    $isLast = $index === count($events) - 1;
                @endphp
                <li class="relative flex gap-4 pb-8 {{ $isLast ? 'pb-0' : '' }}">
                    @if (! $isLast)
                        <span class="absolute right-[17px] top-10 bottom-0 w-0.5 bg-gradient-to-b from-amber-300/80 to-amber-100/40 dark:from-amber-600/50 dark:to-gray-800" aria-hidden="true"></span>
                    @endif

                    <span class="relative z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $style['bg'] }} text-white shadow-md ring-4 {{ $style['ring'] }} dark:ring-gray-900">
                        <x-filament::icon :icon="$style['icon']" class="h-4 w-4" />
                    </span>

                    <div class="min-w-0 flex-1 rounded-2xl bg-gradient-to-l {{ $style['card'] }} p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 transition hover:shadow-md">
                        <p class="font-semibold text-gray-900 dark:text-gray-50">{{ $event['type'] }}</p>
                        <p class="mt-0.5 text-xs font-medium {{ $style['text'] }}">{{ $event['at'] }}</p>

                        @if (! empty($event['user']))
                            <p class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                                <x-filament::icon icon="heroicon-o-user-circle" class="inline h-3.5 w-3.5 opacity-70" />
                                {{ $event['user'] }}
                            </p>
                        @endif

                        @if (! empty($event['meta']['receipt_number']))
                            <p class="mt-2 inline-flex items-center gap-1 rounded-md bg-white/70 px-2 py-0.5 font-mono text-xs text-gray-800 dark:bg-gray-800/80 dark:text-gray-200">
                                حواله {{ $event['meta']['receipt_number'] }}
                            </p>
                        @endif

                        @if (! empty($event['meta']['driver_name']))
                            <p class="mt-2 text-xs text-gray-700 dark:text-gray-300">
                                راننده: <span class="font-medium">{{ $event['meta']['driver_name'] }}</span>
                                @if (! empty($event['meta']['vehicle_plate']))
                                    — ماشین {{ $event['meta']['vehicle_plate'] }}
                                @endif
                            </p>
                        @endif

                        @if (! empty($event['meta']['destination']))
                            <p class="mt-2 text-xs text-gray-700 dark:text-gray-300">
                                مقصد: <span class="font-medium">{{ $event['meta']['destination'] }}</span>
                            </p>
                        @endif

                        @if (! empty($event['meta']['from_warehouse']) && ! empty($event['meta']['to_warehouse']))
                            <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                                <span class="rounded-lg bg-white/80 px-2 py-1 text-gray-800 dark:bg-gray-800 dark:text-gray-100">{{ $event['meta']['from_warehouse'] }}</span>
                                <x-filament::icon icon="heroicon-o-arrow-left" class="h-4 w-4 text-sky-600 shrink-0" />
                                <span class="rounded-lg bg-sky-100/90 px-2 py-1 font-medium text-sky-900 dark:bg-sky-900/50 dark:text-sky-100">{{ $event['meta']['to_warehouse'] }}</span>
                            </div>
                        @endif

                        @if (! empty($event['meta']['warranty_code']))
                            <p class="mt-2 font-mono text-xs text-violet-700 dark:text-violet-300">
                                {{ $event['meta']['warranty_code'] }}
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</div>