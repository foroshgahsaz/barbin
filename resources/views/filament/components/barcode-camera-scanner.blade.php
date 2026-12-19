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