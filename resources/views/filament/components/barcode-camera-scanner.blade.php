@props([
    'wireModel' => 'serial',
    'afterScan' => null,
    'label' => 'اسکن با دوربین',
    'autoStart' => true,
])

@can('warehouse.scan_camera')
    <div
        {{ $attributes->class(['space-y-3']) }}
        x-data="barbinBarcodeCamera({
            wireModel: @js($wireModel),
            afterScan: @js($afterScan),
            label: @js($label),
            autoStart: @js((bool) $autoStart),
            zxingScript: @js(asset('js/zxing-browser.min.js?v=20261219-live-scan')),
        })"
        wire:ignore.self
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $label }}</p>
            <x-filament::button
                type="button"
                :color="$autoStart ? 'gray' : 'primary'"
                icon="heroicon-o-video-camera"
                size="sm"
                x-on:click="toggle()"
                x-bind:disabled="busy"
            >
                <span x-text="open ? 'بستن دوربین' : 'باز کردن دوربین'"></span>
            </x-filament::button>
        </div>

        <ul class="list-inside list-disc space-y-0.5 text-xs text-gray-500 dark:text-gray-400">
            <li>دوربین پشتی را روی <strong>QR</strong> یا <strong>Code 128</strong> بگیرید — مثل اسکن با دوربین گوشی.</li>
            <li>بعد از خواندن، سریال خودکار پر می‌شود و جستجو اجرا می‌شود.</li>
            <li>Chrome اندروید بهترین نتیجه را می‌دهد؛ نور کافی و فاصلهٔ ۱۵–۲۵ سانتی‌متری.</li>
        </ul>

        <template x-if="error">
            <div
                class="rounded-lg border border-danger-500/30 bg-danger-50 px-3 py-2 text-sm text-danger-800 dark:bg-danger-500/10 dark:text-danger-200"
                x-text="error"
            ></div>
        </template>

        <div
            x-show="open || busy"
            x-cloak
            class="barbin-camera-shell overflow-hidden rounded-xl border border-gray-200 bg-black dark:border-gray-700"
        >
            <div :id="regionId" class="barbin-camera-region mx-auto w-full max-w-xl min-h-[220px]"></div>
            <p
                x-show="busy && !error"
                class="py-2 text-center text-xs text-gray-300"
            >
                در حال آماده‌سازی دوربین…
            </p>
        </div>
    </div>
@endcan