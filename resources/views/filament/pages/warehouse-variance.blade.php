<x-filament-panels::page>
    <div class="mb-4 max-w-md">
        {{ $this->form }}
    </div>

    <div class="overflow-x-auto rounded-xl ring-1 ring-gray-950/5">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800">
                <tr>
                    <th class="p-2 text-right">کد کالا</th>
                    <th class="p-2 text-right">مانده مالی</th>
                    <th class="p-2 text-right">انبار کوچک</th>
                    <th class="p-2 text-right">انبار بزرگ</th>
                    <th class="p-2 text-right">انبار تک</th>
                    <th class="p-2 text-right">اختلاف کوچک</th>
                    <th class="p-2 text-right">اختلاف بزرگ</th>
                    <th class="p-2 text-right">اختلاف تک</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        $alert = ($row['diff_small'] ?? 0) !== 0 || ($row['diff_large'] ?? 0) !== 0 || ($row['diff_single'] ?? 0) !== 0;
                    @endphp
                    <tr class="border-t {{ $alert ? 'bg-amber-50 dark:bg-amber-950/30' : '' }}">
                        <td class="p-2 font-mono">{{ $row['product_code'] }}</td>
                        <td class="p-2">{{ $row['finance_qty'] }}</td>
                        <td class="p-2">{{ $row['operational_small'] }}</td>
                        <td class="p-2">{{ $row['operational_large'] }}</td>
                        <td class="p-2">{{ $row['operational_single'] }}</td>
                        <td class="p-2">{{ $row['diff_small'] }}</td>
                        <td class="p-2">{{ $row['diff_large'] }}</td>
                        <td class="p-2">{{ $row['diff_single'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament-panels::page>