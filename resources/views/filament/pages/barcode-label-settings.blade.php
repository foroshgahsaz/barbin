<x-filament-panels::page>
    @php
        $zpl = app(\App\Services\Warehouse\CartonLabelZplGenerator::class)->dimensions();
    @endphp
    <div class="barbin-label-settings">
        <div class="barbin-label-settings__help">
            <h2>چاپ Zebra GK888t</h2>
            <p>
                ابعاد فعلی برچسب: <strong>{{ (int) $zpl['width_mm'] }}×{{ (int) $zpl['height_mm'] }} mm</strong>
                ({{ $zpl['width_dots'] }}×{{ $zpl['height_dots'] }} dot @ {{ $zpl['dpi'] }} dpi).
                چاپ اصلی از حواله ورود یا ایمپورت مالی با دکمه <strong>چاپ Zebra</strong> است.
            </p>
            <ol>
                <li>QZ Tray روی PC انبار باز باشد و نام پرینتر در بخش پایین همین صفحه ذخیره شده باشد.</li>
                <li>از دکمه بالا فایل نمونه <code>.zpl</code> را هم می‌توانید دانلود کنید.</li>
                <li>فارسی با اتصال حروف و فونت انتخاب‌شده در بخش «فونت فارسی» چاپ می‌شود.</li>
                <li>اندازه عنوان محصول و متن گارانتی از همین صفحه قابل تغییر است.</li>
            </ol>
            <table class="barbin-label-settings__table">
                <thead>
                    <tr>
                        <th>هدف</th>
                        <th>کجا در سامانه</th>
                        <th>وضعیت</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>چاپ Zebra GK888t</td>
                        <td>حواله ورود یا ایمپورت مالی → <strong>چاپ Zebra</strong></td>
                        <td>QZ Tray روی PC انبار + نام پرینتر در بخش پایین</td>
                    </tr>
                    <tr>
                        <td>برچسب روی کاغذ A4 (PDF)</td>
                        <td>حواله ورود → ردیف‌ها → «تولید / دانلود بارکد»</td>
                        <td>PDF مرورگر — برای بایگانی یا پرینتر معمولی</td>
                    </tr>
                </tbody>
            </table>
            <p>
                فایل تست عمومی:
                <a href="{{ url('/samples/barbin-zebra-gk888t-sample-100x60mm.zpl') }}" target="_blank" rel="noopener">samples/barbin-zebra-gk888t-sample-100x60mm.zpl</a>
            </p>
        </div>
        <form wire:submit="save" class="space-y-4">
            {{ $this->form }}
            <x-filament::button type="submit">ذخیره</x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
