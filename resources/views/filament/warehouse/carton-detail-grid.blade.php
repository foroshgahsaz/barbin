@php
    /** @var array<string, mixed> $result */
@endphp

<div class="grid gap-6 xl:grid-cols-5">
    <div class="xl:col-span-2">
        @include('filament.warehouse.carton-product-card', ['result' => $result])
    </div>
    <div class="xl:col-span-3 rounded-3xl bg-white p-6 shadow-lg ring-1 ring-amber-500/15 dark:bg-gray-900 dark:ring-amber-500/25">
        @include('filament.warehouse.carton-timeline', ['events' => $result['events'] ?? []])
    </div>
</div>