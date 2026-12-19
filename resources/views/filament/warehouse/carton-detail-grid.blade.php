@php
    /** @var array<string, mixed> $result */
@endphp

<div class="grid gap-6 lg:grid-cols-2">
    <div>
        @include('filament.warehouse.carton-product-card', ['result' => $result])
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-md ring-1 ring-amber-500/15 dark:bg-gray-900 dark:ring-amber-500/25">
        @include('filament.warehouse.carton-timeline', ['events' => $result['events'] ?? []])
    </div>
</div>