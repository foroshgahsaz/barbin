@php
    /** @var \App\Models\SalesFile $record */
    $record = $getRecord();
    $items = $record->items->sortBy('row_number');
@endphp

<div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
    <table dir="rtl" class="fi-ta-table w-full table-auto divide-y divide-gray-200 text-sm dark:divide-white/5">
        <thead class="divide-y divide-gray-200 bg-gray-50 dark:divide-white/5 dark:bg-white/5">
            <tr class="text-start">
                <th class="whitespace-nowrap px-3 py-3.5 text-start font-semibold text-gray-950 dark:text-white">ردیف</th>
                <th class="whitespace-nowrap px-3 py-3.5 text-start font-semibold text-gray-950 dark:text-white">کد کالا</th>
                <th class="min-w-[12rem] px-3 py-3.5 text-start font-semibold text-gray-950 dark:text-white">شرح کالا</th>
                <th class="whitespace-nowrap px-3 py-3.5 text-start font-semibold text-gray-950 dark:text-white">واحد کالا</th>
                <th class="whitespace-nowrap px-3 py-3.5 text-start font-semibold text-gray-950 dark:text-white">مبلغ</th>
                <th class="whitespace-nowrap px-3 py-3.5 text-start font-semibold text-gray-950 dark:text-white">موجودی</th>
                <th class="whitespace-nowrap px-3 py-3.5 text-start font-semibold text-gray-950 dark:text-white">وضعیت تطبیق</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
            @forelse ($items as $item)
                <tr class="text-start">
                    <td class="whitespace-nowrap px-3 py-2 text-gray-700 dark:text-gray-200">{{ $item->row_number }}</td>
                    <td class="whitespace-nowrap px-3 py-2 font-mono text-gray-700 dark:text-gray-200">{{ $item->product_code }}</td>
                    <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $item->description }}</td>
                    <td class="whitespace-nowrap px-3 py-2 text-gray-700 dark:text-gray-200">{{ $item->unit ?: '—' }}</td>
                    <td class="whitespace-nowrap px-3 py-2 text-gray-700 dark:text-gray-200">
                        {{ $item->price !== null ? number_format((float) $item->price, 0, '.', ',') : '—' }}
                    </td>
                    <td class="whitespace-nowrap px-3 py-2 text-gray-700 dark:text-gray-200">
                        {{ \App\Support\StockDisplay::quantityForDisplay(
                            $item->stock_quantity !== null ? (float) $item->stock_quantity : null,
                            $item->stock_status,
                        ) }}
                    </td>
                    <td class="whitespace-nowrap px-3 py-2 text-gray-700 dark:text-gray-200">
                        {{ $item->stock_status?->label() ?? '—' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">ردیفی ثبت نشده است.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>