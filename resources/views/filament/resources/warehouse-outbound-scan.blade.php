<x-filament-panels::page>
    @php
        $lines = $record->lines;
        $expectedTotal = (int) $lines->sum('quantity_expected');
        $scannedTotal = (int) $lines->sum('quantity_scanned');
        $cartonCount = $record->cartonUnits->count();
    @endphp

    <div class="barbin-outbound-scan space-y-5">
        <section class="barbin-outbound-scan__summary">
            <div class="barbin-outbound-scan__summary-main">
                <p class="barbin-outbound-scan__eyebrow">حواله خروج</p>
                <h2 class="barbin-outbound-scan__title">
                    <span class="font-mono">{{ $record->receipt_number }}</span>
                    <span class="barbin-outbound-scan__title-sep">·</span>
                    {{ $record->warehouse->name }}
                </h2>
                @if (filled($record->destination))
                    <p class="barbin-outbound-scan__meta">مقصد: <strong>{{ $record->destination }}</strong></p>
                @endif
                <p class="barbin-outbound-scan__hint">
                    @if ($record->lines_planned)
                        این حواله برنامه دارد؛ فقط کالاهای تعریف‌شده تا سقف تعداد اسکن می‌شوند. پایان با کسری هم مجاز است.
                    @else
                        برنامه از قبل لازم نیست؛ هر کارتن اسکن‌شده خودش ردیف حواله را می‌سازد.
                    @endif
                </p>
            </div>
            <dl class="barbin-outbound-scan__stats">
                <div>
                    <dt>کارتن اسکن‌شده</dt>
                    <dd>{{ $cartonCount }}</dd>
                </div>
                <div>
                    <dt>جمع اسکن خطوط</dt>
                    <dd>{{ $scannedTotal }}@if ($expectedTotal > 0)<span class="barbin-outbound-scan__stats-muted"> / {{ $expectedTotal }}</span>@endif</dd>
                </div>
                <div>
                    <dt>وضعیت</dt>
                    <dd>{{ $record->status?->labelFa() ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        <div class="barbin-outbound-scan__workspace">
            <section class="barbin-outbound-scan__panel">
                <h3 class="barbin-outbound-scan__panel-title">اسکن بارکد کارتن</h3>
                <div class="barbin-outbound-scan__scanner">
                    @include('filament.components.barcode-camera-scanner', [
                        'wireModel' => 'serial',
                        'afterScan' => 'submitScan',
                        'label' => 'اسکن خروج با دوربین',
                    ])
                </div>
                <form wire:submit="submitScan" class="barbin-outbound-scan__scan-form">
                    <input
                        type="text"
                        wire:model="serial"
                        autofocus
                        class="barbin-outbound-scan__serial-input"
                        placeholder="اسکن یا تایپ سریال کارتن..."
                        autocomplete="off"
                    />
                    <x-filament::button type="submit" icon="heroicon-o-plus-circle">ثبت روی حواله</x-filament::button>
                </form>

                @if ($lastMessage)
                    <div @class([
                        'barbin-outbound-scan__flash',
                        'is-ok' => $lastOk,
                        'is-error' => ! $lastOk,
                    ])>
                        {{ $lastMessage }}
                    </div>
                @endif
            </section>

            <section class="barbin-outbound-scan__panel barbin-outbound-scan__finish">
                <h3 class="barbin-outbound-scan__panel-title">پایان و صدور حواله</h3>
                <p class="barbin-outbound-scan__hint">
                    با پایان، کارتن‌های اسکن‌شده از موجودی کم می‌شوند و حواله برای چاپ به راننده آماده است.
                </p>
                <label class="barbin-outbound-scan__field">
                    <span>نام راننده</span>
                    <input type="text" wire:model="driverName" class="barbin-outbound-scan__input" />
                </label>
                <label class="barbin-outbound-scan__field">
                    <span>شماره ماشین</span>
                    <input type="text" wire:model="vehiclePlate" class="barbin-outbound-scan__input" dir="ltr" />
                </label>
                <x-filament::button
                    type="button"
                    color="success"
                    icon="heroicon-o-check-badge"
                    class="w-full"
                    wire:click="finishReceipt"
                    wire:confirm="حواله صادر شود و موجودی کم شود؟"
                >
                    پایان و صدور حواله
                </x-filament::button>
            </section>
        </div>

        @if ($lastScan)
            <section class="barbin-outbound-scan__last">
                <div class="barbin-outbound-scan__last-grid">
                    <div class="barbin-outbound-scan__product">
                        <p class="barbin-outbound-scan__eyebrow">آخرین اسکن</p>
                        <p class="barbin-outbound-scan__product-title">{{ $lastScan['description'] ?? '—' }}</p>
                        <dl class="barbin-outbound-scan__product-meta">
                            <div><dt>کد</dt><dd class="font-mono">{{ $lastScan['product_code'] }}</dd></div>
                            <div><dt>سریال</dt><dd class="font-mono">{{ $lastScan['serial'] }}</dd></div>
                            <div><dt>کارتن</dt><dd>{{ $lastScan['half_role'] }}</dd></div>
                            <div><dt>انبار</dt><dd>{{ $lastScan['warehouse'] }}</dd></div>
                            <div><dt>وضعیت</dt><dd>{{ $lastScan['status_fa'] ?? $lastScan['status'] }}</dd></div>
                        </dl>
                    </div>
                    <div class="barbin-outbound-scan__timeline">
                        @include('filament.warehouse.carton-timeline', ['events' => array_slice($lastScan['events'] ?? [], 0, 4)])
                    </div>
                </div>
            </section>
        @endif

        <div class="barbin-outbound-scan__tables">
            <section class="barbin-outbound-scan__table-block">
                <h3 class="barbin-outbound-scan__panel-title">پیشرفت خطوط</h3>
                <table class="barbin-data-table barbin-data-table--flush">
                    <thead>
                        <tr>
                            <th>کد</th>
                            <th>شرح</th>
                            <th class="barbin-data-table__num">باید</th>
                            <th class="barbin-data-table__num">اسکن</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lines as $line)
                            @php
                                $done = $line->quantity_expected > 0 && $line->quantity_scanned >= $line->quantity_expected;
                                $over = $line->quantity_expected > 0 && $line->quantity_scanned > $line->quantity_expected;
                            @endphp
                            <tr @class(['is-complete' => $done, 'is-over' => $over])>
                                <td class="font-mono">{{ $line->product_code }}</td>
                                <td>{{ $line->description ?: '—' }}</td>
                                <td class="barbin-data-table__num">{{ $line->quantity_expected }}</td>
                                <td class="barbin-data-table__num">
                                    <span @class(['barbin-outbound-scan__qty', 'is-done' => $done])>{{ $line->quantity_scanned }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="barbin-data-table__empty">هنوز کارتنی اسکن نشده است.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="barbin-outbound-scan__table-block">
                <h3 class="barbin-outbound-scan__panel-title">کارتن‌های اسکن‌شده</h3>
                <table class="barbin-data-table barbin-data-table--flush">
                    <thead>
                        <tr>
                            <th>سریال</th>
                            <th>کد</th>
                            <th>نوع</th>
                            <th class="barbin-data-table__actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($record->cartonUnits as $unit)
                            <tr>
                                <td class="font-mono">{{ $unit->serial }}</td>
                                <td class="font-mono">{{ $unit->product_code }}</td>
                                <td>{{ $unit->half_role?->labelFa() }}</td>
                                <td class="barbin-data-table__actions">
                                    <button
                                        type="button"
                                        class="barbin-outbound-scan__remove"
                                        wire:click="removeScan('{{ $unit->serial }}')"
                                        wire:confirm="این کارتن از حواله برداشته شود؟"
                                    >
                                        برداشتن
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="barbin-data-table__empty">کارتنی اسکن نشده است.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-filament-panels::page>