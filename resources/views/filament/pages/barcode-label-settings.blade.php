<x-filament-panels::page>
    @php
        $zpl = app(\App\Services\Warehouse\CartonLabelZplGenerator::class)->dimensions();
    @endphp
    <div class="mb-6 max-w-2xl rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm leading-relaxed dark:border-gray-700 dark:bg-gray-900/40">
        <p class="font-semibold text-gray-900 dark:text-gray-100">تست پرینتر Zebra GK888t (USB)</p>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
            <strong>چاپ از PDF (پیشنهاد انبار):</strong> حواله ورود → <strong>PDF حرارتی</strong> — هر صفحه یک لیبل 100×60 mm.
            در ویندوز PDF را با پرینتر <strong>ZDesigner GK888t</strong> بزنید؛ اندازه کاغذ همان 10×6 cm و «Actual size».
            ZPL/QZ اختیاری است.
        </p>
        <p class="mt-2 text-gray-700 dark:text-gray-300">
            ابعاد پیش‌فرض برچسب: <strong>{{ (int) $zpl['width_mm'] }}×{{ (int) $zpl['height_mm'] }} mm</strong>
            ({{ $zpl['width_dots'] }}×{{ $zpl['height_dots'] }} dot @ {{ $zpl['dpi'] }} dpi).
            اگر رول شما متفاوت است بعداً در <code class="text-xs">.env</code>
            مقادیر <code class="text-xs">BARBIN_ZPL_WIDTH_MM</code> / <code class="text-xs">BARBIN_ZPL_HEIGHT_MM</code> را تنظیم می‌کنیم.
        </p>
        <ol class="mt-3 list-decimal space-y-1 ps-5 text-gray-700 dark:text-gray-300">
            <li>از دکمه بالا فایل <code class="text-xs">.zpl</code> را دانلود کنید.</li>
            <li>در PC انبار: <strong>Zebra Setup Utilities</strong> → Send File → همان پرینتر USB → فایل را بفرستید.</li>
            <li>فارسی روی Zebra با <strong>اتصال حروف</strong> (ar-php) و فونت <strong>DejaVu Sans</strong> (همان بسته PDF، شبیه Tahoma).
                برای Peyda: <code class="text-xs">BARBIN_ZPL_PERSIAN_RASTER_FONT=peyda</code>
            </li>
            <li>یا فایل را با Notepad باز کنید و از همان ابزار «Open &amp; Print» بزنید.</li>
            <li>اگر برش یا جا نادرست بود، ابعاد رول را بگویید تا layout را تنظیم کنیم.</li>
        </ol>
        <div class="mt-4 overflow-x-auto rounded-lg border border-amber-200 bg-amber-50/80 dark:border-amber-900/50 dark:bg-amber-950/20">
            <table class="min-w-full text-start text-xs text-gray-800 dark:text-gray-200">
                <thead class="border-b border-amber-200 bg-amber-100/60 dark:border-amber-900 dark:bg-amber-950/40">
                    <tr>
                        <th class="px-3 py-2 font-semibold">هدف</th>
                        <th class="px-3 py-2 font-semibold">کجا در سامانه</th>
                        <th class="px-3 py-2 font-semibold">وضعیت</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-100 dark:divide-amber-900/40">
                    <tr>
                        <td class="px-3 py-2">چاپ Zebra GK888t (100×60 ZPL)</td>
                        <td class="px-3 py-2">حواله ورود یا ایمپورت مالی → <strong>چاپ Zebra</strong></td>
                        <td class="px-3 py-2">QZ Tray روی PC انبار + نام پرینتر در بخش پایین</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2">برچسب روی کاغذ A4 (PDF)</td>
                        <td class="px-3 py-2">حواله ورود → ردیف‌ها → «تولید / دانلود بارکد»</td>
                        <td class="px-3 py-2">PDF مرورگر — برای پرینتر لیبل USB مناسب نیست</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
            فایل تست عمومی:
            <a class="underline" href="{{ url('/samples/barbin-zebra-gk888t-sample-100x60mm.zpl') }}" target="_blank" rel="noopener">samples/barbin-zebra-gk888t-sample-100x60mm.zpl</a>
        </p>
    </div>
    <form wire:submit="save" class="max-w-2xl space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit">ذخیره</x-filament::button>
    </form>
</x-filament-panels::page>