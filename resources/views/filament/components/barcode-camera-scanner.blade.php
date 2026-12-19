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
        <div class="flex flex-wrap items-center gap-2">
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

            <label class="inline-flex cursor-pointer">
                <input
                    type="file"
                    accept="image/*"
                    capture="environment"
                    class="sr-only"
                    x-on:change="scanImageFile($event.target.files?.[0]); $event.target.value = ''"
                    x-bind:disabled="busy"
                />
                <span class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 fi-btn-color-gray fi-size-sm fi-btn-size-sm gap-1 px-2.5 py-1.5 text-xs inline-grid shadow-sm bg-white text-gray-950 hover:bg-gray-50 dark:bg-white/5 dark:text-white dark:hover:bg-white/10 ring-1 ring-gray-950/10 dark:ring-white/20">
                    <x-filament::icon icon="heroicon-o-photo" class="h-4 w-4" />
                    عکس از بارکد
                </span>
            </label>
        </div>

        <ul class="list-inside list-disc space-y-0.5 text-xs text-gray-500 dark:text-gray-400">
            <li>بارکد خطی <strong class="font-medium text-gray-600 dark:text-gray-300">Code 128</strong> (سریال <span dir="ltr" class="font-mono">BRB-…</span>) — نه QR.</li>
            <li>برچسب را افقی نگه دارید، نور کافی، فاصله ۲۰–۳۰ سانتی‌متری از دوربین.</li>
            <li>Chrome اندروید بهترین نتیجه را دارد؛ برچسب PDF قدیمی کوچک بود — دوباره PDF بگیرید یا سریال زیر بارکد را دستی بزنید.</li>
        </ul>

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