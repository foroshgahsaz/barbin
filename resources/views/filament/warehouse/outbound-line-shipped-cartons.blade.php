@php
    /** @var array<int, array<string, mixed>> $results */
    /** @var string $productCode */
@endphp

<div class="space-y-4 text-sm">
    <p class="text-gray-600 dark:text-gray-300">
        کارتن‌های اسکن‌شده برای کد <span class="font-mono font-semibold">{{ $productCode }}</span>
    </p>

    @if (empty($results))
        <p class="rounded-xl border border-dashed border-gray-300 px-4 py-8 text-center text-gray-500 dark:border-gray-600">
            هنوز کارتنی برای این خط اسکن نشده است.
        </p>
    @else
        @foreach ($results as $index => $result)
            @if ($index > 0)
                <hr class="border-gray-200 dark:border-gray-700" />
            @endif
            @include('filament.warehouse.carton-detail-grid', ['result' => $result])
        @endforeach
    @endif
</div>