<x-filament-panels::page>
    @if ($cartonPreview)
        <div class="mb-6 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            @include('filament.warehouse.carton-product-card', ['result' => $cartonPreview])
        </div>
    @endif

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-start">
        @include('filament.components.barcode-camera-scanner', [
            'wireModel' => 'data.serial',
            'afterScan' => 'loadCartonBom',
            'label' => 'اسکن سریال کارتن',
        ])
        @include('filament.components.barcode-camera-scanner', [
            'wireModel' => 'data.component_scan',
            'afterScan' => null,
            'label' => 'اسکن قلم داخل کارتن',
        ])
    </div>

    <form wire:submit="submitInspection" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit" size="lg">
            ثبت کنترل
        </x-filament::button>
    </form>
</x-filament-panels::page>