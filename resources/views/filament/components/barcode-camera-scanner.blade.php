@props([
    'wireModel' => 'serial',
    'afterScan' => null,
    'label' => 'اسکن با دوربین',
])

@can('warehouse.scan_camera')
    <div
        {{ $attributes->class(['space-y-2']) }}
        x-data="barbinBarcodeCamera({
            wireModel: @js($wireModel),
            afterScan: @js($afterScan),
            label: @js($label),
        })"
        wire:ignore.self
    >
        <x-filament::button
            type="button"
            color="gray"
            icon="heroicon-o-camera"
            size="sm"
            x-on:click="toggle()"
            x-bind:disabled="busy"
        >
            <span x-text="open ? 'بستن دوربین' : label"></span>
        </x-filament::button>

        <p class="text-xs text-gray-500 dark:text-gray-400">
            فقط برای نقش‌هایی که دسترسی «اسکن با دوربین» دارند. روی موبایل اجازه دوربین را بدهید.
        </p>

        <template x-if="error">
            <div
                class="rounded-lg border border-danger-500/30 bg-danger-50 px-3 py-2 text-sm text-danger-800 dark:bg-danger-500/10 dark:text-danger-200"
                x-text="error"
            ></div>
        </template>

        <div
            x-show="open"
            x-cloak
            class="barbin-camera-shell overflow-hidden rounded-xl border border-gray-200 bg-black/90 dark:border-gray-700"
        >
            <div :id="regionId" class="barbin-camera-region mx-auto max-h-[260px] w-full max-w-lg"></div>
        </div>
    </div>
@endcan