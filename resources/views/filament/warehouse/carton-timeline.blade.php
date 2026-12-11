@php
    /** @var array<int, array{type: string, at: string, user: ?string, meta: ?array}> $events */
@endphp
<div class="relative mt-4 pr-2">
    <h4 class="text-base font-bold text-amber-700 dark:text-amber-400 mb-4">مسیر کارتن (ورود تا خروج)</h4>
    @if (empty($events))
        <p class="text-sm text-gray-500">رویدادی ثبت نشده است.</p>
    @else
        <ol class="relative border-r-2 border-amber-200 dark:border-amber-700 mr-3 space-y-6">
            @foreach ($events as $event)
                <li class="relative pr-6">
                    <span class="absolute -right-[9px] top-1 flex h-4 w-4 items-center justify-center rounded-full bg-amber-500 ring-4 ring-white dark:ring-gray-900"></span>
                    <div class="rounded-lg bg-gradient-to-l from-amber-50 to-white dark:from-gray-800 dark:to-gray-900 p-3 shadow-sm ring-1 ring-amber-100 dark:ring-gray-700">
                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $event['type'] }}</p>
                        <p class="text-xs text-amber-800 dark:text-amber-300 mt-0.5">{{ $event['at'] }}</p>
                        @if (! empty($event['user']))
                            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">توسط: {{ $event['user'] }}</p>
                        @endif
                        @if (! empty($event['meta']['receipt_number']))
                            <p class="text-xs font-mono mt-1">حواله: {{ $event['meta']['receipt_number'] }}</p>
                        @endif
                        @if (! empty($event['meta']['destination']))
                            <p class="text-xs mt-1">مقصد: {{ $event['meta']['destination'] }}</p>
                        @endif
                        @if (! empty($event['meta']['from_warehouse']) && ! empty($event['meta']['to_warehouse']))
                            <p class="text-sm mt-2 text-blue-800 dark:text-blue-300">
                                {{ $event['meta']['from_warehouse'] }} ← {{ $event['meta']['to_warehouse'] }}
                            </p>
                        @endif
                        @if (! empty($event['meta']['warranty_code']))
                            <p class="text-xs mt-1">گارانتی: {{ $event['meta']['warranty_code'] }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</div>