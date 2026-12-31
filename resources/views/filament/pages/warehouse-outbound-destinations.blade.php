<x-filament-panels::page>
    <div class="space-y-5">
        <div class="flex flex-wrap gap-2">
            <x-filament::button type="button" size="sm" color="gray" wire:click="setRange('today')">امروز</x-filament::button>
            <x-filament::button type="button" size="sm" color="gray" wire:click="setRange('week')">۷ روز اخیر</x-filament::button>
            <x-filament::button type="button" size="sm" color="gray" wire:click="setRange('month')">این ماه</x-filament::button>
            <x-filament::button type="button" size="sm" color="gray" wire:click="setRange('prev_month')">ماه قبل</x-filament::button>
        </div>

        <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
            {{ $this->form }}
            <p class="mt-3 text-xs text-gray-500">بازه شمسی: {{ $this->rangeLabel() }}</p>
            <p class="mt-1 text-xs text-gray-500">
                تعداد و ارزش فقط از کارتن‌هایی حساب می‌شود که در این بازه واقعاً اسکن و خارج شده‌اند.
                ارزش ریالی = قیمت خرید آخرین موجودی تأییدشده × تعداد ست.
                برای کالای دوکارتنه، ست کامل یعنی یک نیمه کوچک و یک نیمه بزرگ.
            </p>
            @if (! empty($report['snapshot_label'] ?? null))
                <p class="mt-2 text-xs text-gray-500">
                    منبع قیمت خرید: آخرین snapshot تأییدشده — {{ $report['snapshot_label'] }}
                </p>
            @endif
        </div>

        @php
            $totals = $detail['totals'] ?? ($report['totals'] ?? []);
            if ($detail) {
                $totals['destinations'] = 1;
                $totals['missing_destination_receipts'] = ($detail['key'] ?? '') === \App\Services\Warehouse\OutboundDestinationReportService::NONE_KEY
                    ? (int) ($detail['totals']['receipts'] ?? 0)
                    : 0;
            }
        @endphp
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl bg-white p-4 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-xs text-gray-500">مقصد</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format((int) ($totals['destinations'] ?? 0)) }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-xs text-gray-500">حواله / کارتن</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format((int) ($totals['receipts'] ?? 0)) }} <span class="text-base font-medium text-gray-500">/ {{ number_format((int) ($totals['cartons'] ?? 0)) }}</span></p>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-xs text-gray-500">ست خارج‌شده</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format((int) ($totals['sets'] ?? 0)) }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-xs text-gray-500">ارزش خرید (ریال)</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format((float) ($totals['purchase_value'] ?? 0)) }}</p>
            </div>
        </div>

        @if (($totals['unpriced_sets'] ?? 0) > 0 || ($totals['incomplete_pairs'] ?? 0) > 0 || ($totals['missing_destination_receipts'] ?? 0) > 0)
            <div class="rounded-xl border border-amber-300/60 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-500/10 dark:text-amber-100">
                @if (($totals['missing_destination_receipts'] ?? 0) > 0)
                    <p>{{ number_format((int) $totals['missing_destination_receipts']) }} حواله بدون مقصد ثبت شده است.</p>
                @endif
                @if (($totals['unpriced_sets'] ?? 0) > 0)
                    <p>{{ number_format((int) $totals['unpriced_sets']) }} ست قیمت خرید در موجودی تأییدشده ندارد و در ارزش ریالی نیامده است.</p>
                @endif
                @if (($totals['incomplete_pairs'] ?? 0) > 0)
                    <p>{{ number_format((int) $totals['incomplete_pairs']) }} نیمهٔ جفت‌نشده خارج شده؛ در تعداد ست فقط جفت کامل حساب شده است.</p>
                @endif
            </div>
        @endif

        @if ($detail)
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs text-gray-500">جزئیات مقصد</p>
                    <h2 class="text-xl font-bold">{{ $detail['destination'] }}</h2>
                </div>
                <x-filament::button type="button" color="gray" wire:click="clearDestination">بازگشت به همه مقاصد</x-filament::button>
            </div>

            <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-right dark:bg-gray-800">
                        <tr>
                            <th class="p-3">حواله</th>
                            <th class="p-3">انبار</th>
                            <th class="p-3">وضعیت</th>
                            <th class="p-3">کارتن</th>
                            <th class="p-3">ست</th>
                            <th class="p-3">ارزش خرید</th>
                            <th class="p-3">آخرین خروج</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($detail['receipts'] as $receipt)
                            <tr class="border-t border-gray-100 dark:border-white/10">
                                <td class="p-3 font-mono">
                                    @if ($receipt['id'])
                                        <a class="text-amber-700 hover:underline" href="{{ \App\Filament\Resources\WarehouseOutboundReceiptResource::getUrl('view', ['record' => $receipt['id']]) }}">{{ $receipt['receipt_number'] }}</a>
                                    @else
                                        {{ $receipt['receipt_number'] }}
                                    @endif
                                </td>
                                <td class="p-3">{{ $receipt['warehouse'] }}</td>
                                <td class="p-3">{{ $receipt['status'] }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($receipt['cartons']) }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($receipt['sets']) }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($receipt['purchase_value']) }}</td>
                                <td class="p-3">{{ \App\Support\JalaliDate::format($receipt['shipped_at'], 'Y/m/d H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td class="p-4 text-gray-500" colspan="7">در این بازه خروجی برای این مقصد نیست.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-right dark:bg-gray-800">
                        <tr>
                            <th class="p-3">کد کالا</th>
                            <th class="p-3">شرح</th>
                            <th class="p-3">کارتن</th>
                            <th class="p-3">ست</th>
                            <th class="p-3">قیمت خرید</th>
                            <th class="p-3">ارزش خرید</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($detail['products'] as $product)
                            <tr class="border-t border-gray-100 dark:border-white/10">
                                <td class="p-3 font-mono">{{ $product['product_code'] }}</td>
                                <td class="p-3">{{ $product['description'] ?: '—' }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($product['cartons']) }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($product['sets']) }}</td>
                                <td class="p-3 tabular-nums">{{ $product['purchase_price'] !== null ? number_format($product['purchase_price']) : '—' }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($product['purchase_value']) }}</td>
                            </tr>
                        @empty
                            <tr><td class="p-4 text-gray-500" colspan="6">کالایی خارج نشده است.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="overflow-x-auto rounded-2xl bg-white ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-right dark:bg-gray-800">
                        <tr>
                            <th class="p-3">مقصد</th>
                            <th class="p-3">حواله</th>
                            <th class="p-3">کارتن</th>
                            <th class="p-3">ست</th>
                            <th class="p-3">ارزش خرید</th>
                            <th class="p-3">آخرین خروج</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($report['destinations'] ?? []) as $row)
                            <tr class="border-t border-gray-100 dark:border-white/10">
                                <td class="p-3 font-semibold">{{ $row['destination'] }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($row['receipts']) }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($row['cartons']) }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($row['sets']) }}</td>
                                <td class="p-3 tabular-nums">{{ number_format($row['purchase_value']) }}</td>
                                <td class="p-3">{{ \App\Support\JalaliDate::format($row['last_shipped_at'], 'Y/m/d H:i') }}</td>
                                <td class="p-3">
                                    <x-filament::button type="button" size="sm" wire:click="openDestination({{ \Illuminate\Support\Js::from($row['key']) }})">
                                        جزئیات
                                    </x-filament::button>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="p-6 text-center text-gray-500" colspan="7">در این بازه خروج ثبت‌شده‌ای نیست.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
