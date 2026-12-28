<x-filament-panels::page>
    @php
        $zpl = app(\App\Services\Warehouse\CartonLabelZplGenerator::class)->dimensions();
    @endphp
    <div class="mb-6 max-w-2xl rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm leading-relaxed dark:border-gray-700 dark:bg-gray-900/40">
        <p class="font-semibold text-gray-900 dark:text-gray-100">تست پرینتر Zebra GK888t (USB)</p>
        <p class="mt-2 text-gray-700 dark:text-gray-300">
            ابعاد پیش‌فرض برچسب: <strong>{{ (int) $zpl['width_mm'] }}×{{ (int) $zpl['height_mm'] }} mm</strong>
            ({{ $zpl['width_dots'] }}×{{ $zpl['height_dots'] }} dot @ {{ $zpl['dpi'] }} dpi).
            اگر رول شما متفاوت است بعداً در <code class="text-xs">.env</code>
            مقادیر <code class="text-xs">BARBIN_ZPL_WIDTH_MM</code> / <code class="text-xs">BARBIN_ZPL_HEIGHT_MM</code> را تنظیم می‌کنیم.
        </p>
        <ol class="mt-3 list-decimal space-y-1 ps-5 text-gray-700 dark:text-gray-300">
            <li>از دکمه بالا فایل <code class="text-xs">.zpl</code> را دانلود کنید.</li>
            <li>در PC انبار: <strong>Zebra Setup Utilities</strong> → Send File → همان پرینتر USB → فایل را بفرستید.</li>
            <li>یا فایل را با Notepad باز کنید و از همان ابزار «Open &amp; Print» بزنید.</li>
            <li>اگر برش یا جا نادرست بود، ابعاد رول را بگویید تا layout را تنظیم کنیم.</li>
        </ol>
        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
            فاز بعد: دکمه «چاپ مستقیم» با QZ Tray روی همان سیستم + ثبت «چاپ شده» در سامانه.
            نمونهٔ بدون لاگین (فقط تست): <a class="underline" href="{{ url('/samples/barbin-zebra-gk888t-sample-100x50mm.zpl') }}" target="_blank" rel="noopener">فایل ثابت در public/samples</a>
        </p>
    </div>
    <form wire:submit="save" class="max-w-2xl space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit">ذخیره</x-filament::button>
    </form>
</x-filament-panels::page>