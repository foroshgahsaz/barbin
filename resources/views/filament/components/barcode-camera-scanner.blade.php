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
            zxingScript: @js(asset('js/zxing-browser.min.js?v=20261219-zxingbrowser-fix')),
        })"
        wire:ignore.self
    >
        <div class="flex flex-wrap items-center gap-2">
            <label class="inline-flex cursor-pointer">
                <input
                    type="file"
                    accept="image/*"
                    capture="environment"
                    class="sr-only"
                    x-on:change="scanImageFile($event.target.files?.[0]); $event.target.value = ''"
                    x-bind:disabled="busy"
                />
                <span class="fi-btn relative grid-flow-col items-center justify-center font-semibold outline-none transition duration-75 fi-btn-color-success fi-size-sm gap-1.5 px-3 py-2 text-xs inline-grid shadow-sm text-white ring-0" style="background-color:#059669">
                    <x-filament::icon icon="heroicon-o-camera" class="h-4 w-4" />
                    عکس از بارکد (پیشنهادی)
                </span>
            </label>

            <x-filament::button
                type="button"
                color="gray"
                icon="heroicon-o-video-camera"
                size="sm"
                x-on:click="toggle()"
                x-bind:disabled="busy"
            >
                <span x-text="open ? 'بستن دوربین زنده' : 'دوربین زنده'"></span>
            </x-filament::button>

        </div>

        <ul class="list-inside list-disc space-y-0.5 text-xs text-gray-500 dark:text-gray-400">
            <li>برچسب جدید <strong class="font-medium text-gray-600 dark:text-gray-300">QR</strong> (بالا) + <strong>Code 128</strong> (پایین) — هر دو همان سریال <span dir="ltr" class="font-mono">BRB-…</span> را دارند.</li>
            <li>روی گوشی: <strong>عکس از بارکد</strong> را بزنید و مربع QR را در کادر بگیرید (از دوربین زنده معمولاً راحت‌تر است).</li>
            <li>اسکنر دستی انبار همچنان روی نوار Code 128 کار می‌کند.</li>
            <li>برچسب قدیمی فقط Code 128؟ همان دکمه عکس را با نور کافی و افقی امتحان کنید.</li>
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