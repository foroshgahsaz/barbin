<x-filament-panels::page>
    @php
        $zpl = app(\App\Services\Warehouse\CartonLabelZplGenerator::class)->dimensions();
    @endphp
    <div class="mb-6 max-w-2xl rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm leading-relaxed dark:border-gray-700 dark:bg-gray-900/40">
        <p class="font-semibold text-gray-900 dark:text-gray-100">چاپ Zebra GK888t</p>
        <p class="mt-2 text-gray-700 dark:text-gray-300">
            ابعاد فعلی برچسب: <strong>{{ (int) $zpl['width_mm'] }}×{{ (int) $zpl['height_mm'] }} mm</strong>
            ({{ $zpl['width_dots'] }}×{{ $zpl['height_dots'] }} dot @ {{ $zpl['dpi'] }} dpi).
            چاپ اصلی از حواله ورود یا ایمپورت مالی با دکمه <strong>چاپ Zebra</strong> است.
        </p>
        <ol class="mt-3 list-decimal space-y-1 ps-5 text-gray-700 dark:text-gray-300">
            <li>QZ Tray روی PC انبار باز باشد و نام پرینتر در بخش پایین همین صفحه ذخیره شده باشد.</li>
            <li>از دکمه بالا فایل نمونه <code class="text-xs">.zpl</code> را هم می‌توانید دانلود کنید.</li>
            <li>فارسی با اتصال حروف و فونت انتخاب‌شده در بخش «فونت فارسی» چاپ می‌شود.</li>
            <li>اندازه عنوان محصول و متن گارانتی از همین صفحه قابل تغییر است.</li>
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
                        <td class="px-3 py-2">چاپ Zebra GK888t</td>
                        <td class="px-3 py-2">حواله ورود یا ایمپورت مالی → <strong>چاپ Zebra</strong></td>
                        <td class="px-3 py-2">QZ Tray روی PC انبار + نام پرینتر در بخش پایین</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2">برچسب روی کاغذ A4 (PDF)</td>
                        <td class="px-3 py-2">حواله ورود → ردیف‌ها → «تولید / دانلود بارکد»</td>
                        <td class="px-3 py-2">PDF مرورگر — برای بایگانی یا پرینتر معمولی</td>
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
