<div class="text-sm max-h-96 overflow-y-auto">
    @if ($units->isEmpty())
        <p class="text-gray-500">هنوز سریالی تولید نشده. «تولید سریال» را بزنید (بدون نیاز به چاپ).</p>
    @else
        <table class="min-w-full">
            <thead>
                <tr class="border-b text-right">
                    <th class="p-2">سریال</th>
                    <th class="p-2">نوع</th>
                    <th class="p-2">چاپ لیبل</th>
                    <th class="p-2">وضعیت</th>
                    <th class="p-2"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($units as $unit)
                    <tr class="border-b border-gray-100">
                        <td class="p-2 font-mono text-xs ltr:text-left">{{ $unit->serial }}</td>
                        <td class="p-2">{{ $unit->half_role->labelFa(null) }}</td>
                        <td class="p-2">
                            @if ($unit->label_printed_at)
                                <span class="text-emerald-700 dark:text-emerald-400 text-xs" title="{{ $unit->label_printed_at }}">چاپ شده</span>
                            @else
                                <span class="text-gray-400 text-xs">فقط تولید</span>
                            @endif
                        </td>
                        <td class="p-2">{{ $unit->status->value }}</td>
                        <td class="p-2">
                            <a
                                href="{{ \App\Filament\Pages\WarehouseCartonScanPage::getUrl().'?serial='.urlencode($unit->serial) }}"
                                class="text-amber-700 hover:underline text-xs"
                                target="_blank"
                            >تایم‌لاین</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>