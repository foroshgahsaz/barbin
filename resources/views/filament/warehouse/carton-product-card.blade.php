@php
    /** @var array<string, mixed> $result */
    $statusBadge = function (?string $status): array {
        return match ($status) {
            'in_stock' => ['label' => 'در انبار', 'class' => 'bg-emerald-500/15 text-emerald-800 ring-emerald-500/25 dark:text-emerald-300'],
            'shipped' => ['label' => 'خارج شده', 'class' => 'bg-rose-500/15 text-rose-800 ring-rose-500/25 dark:text-rose-300'],
            'void' => ['label' => 'باطل', 'class' => 'bg-gray-500/15 text-gray-700 ring-gray-500/25 dark:text-gray-300'],
            default => ['label' => $status ?? '—', 'class' => 'bg-amber-500/15 text-amber-800 ring-amber-500/25'],
        };
    };
    $badge = $statusBadge($result['status'] ?? null);
    $badge['label'] = $result['status_fa'] ?? $badge['label'];
@endphp

<div class="overflow-hidden rounded-2xl bg-white shadow-md ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    @if (! empty($result['barcode_data_uri']))
        <div class="bg-gradient-to-b from-gray-50 to-white px-6 pt-6 pb-2 text-center dark:from-gray-800 dark:to-gray-900">
            <img src="{{ $result['barcode_data_uri'] }}" alt="" class="mx-auto max-h-10 w-[88%] object-contain" />
            <p class="mt-2 font-mono text-xs tracking-wider text-gray-500 dark:text-gray-400" dir="ltr">{{ $result['serial'] }}</p>
        </div>
    @endif

    <div class="space-y-4 p-6 pt-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">
                {{ $badge['label'] }}
            </span>
            <span class="rounded-lg bg-gray-100 px-2.5 py-1 font-mono text-sm text-gray-800 dark:bg-gray-800 dark:text-gray-100">
                {{ $result['product_code'] }}
            </span>
        </div>

        <h3 class="text-xl font-bold leading-snug text-gray-900 dark:text-white">
            {{ $result['description'] ?? 'بدون شرح' }}
        </h3>

        <dl class="grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-xl bg-amber-500/10 p-3 ring-1 ring-amber-500/15 dark:bg-amber-500/5">
                <dt class="text-xs text-gray-500 dark:text-gray-400">نوع کارتن</dt>
                <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ $result['half_role'] }}</dd>
            </div>
            <div class="rounded-xl bg-sky-500/10 p-3 ring-1 ring-sky-500/15 dark:bg-sky-500/5">
                <dt class="text-xs text-gray-500 dark:text-gray-400">انبار فعلی</dt>
                <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ $result['warehouse'] }}</dd>
            </div>
            @if (! empty($result['content_status_fa']))
                <div class="rounded-xl bg-violet-500/10 p-3 ring-1 ring-violet-500/15 dark:bg-violet-500/5">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">محتوای کارتن</dt>
                    <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ $result['content_status_fa'] }}</dd>
                </div>
            @endif
            <div class="col-span-2 rounded-xl bg-gray-50 p-3 ring-1 ring-gray-200/80 dark:bg-gray-800/50 dark:ring-gray-700">
                <dt class="text-xs text-gray-500 dark:text-gray-400">ورود به انبار</dt>
                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                    {{ $result['received_at'] }}
                    @if (! empty($result['inbound_receipt']))
                        <span class="mr-1 font-mono text-xs text-gray-500">· {{ $result['inbound_receipt'] }}</span>
                    @endif
                </dd>
            </div>
            @if (! empty($result['shipped_at']) && $result['shipped_at'] !== '—')
                <div class="col-span-2 rounded-xl bg-rose-500/10 p-3 ring-1 ring-rose-500/15">
                    <dt class="text-xs text-rose-700/80 dark:text-rose-300/80">خروج</dt>
                    <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                        {{ $result['shipped_at'] }}
                        @if (! empty($result['outbound_receipt']))
                            <span class="font-mono text-xs">· {{ $result['outbound_receipt'] }}</span>
                        @endif
                    </dd>
                    @if (! empty($result['outbound_destination']))
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">مقصد: {{ $result['outbound_destination'] }}</p>
                    @endif
                </div>
            @endif
            @if (! empty($result['warranty_code']))
                <div class="col-span-2 rounded-xl bg-violet-500/10 p-3 ring-1 ring-violet-500/20">
                    <dt class="text-xs text-violet-700 dark:text-violet-300">گارانتی فعال</dt>
                    <dd class="mt-1 font-mono font-semibold text-violet-900 dark:text-violet-100">{{ $result['warranty_code'] }}</dd>
                    <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">{{ $result['warranty_activated_at'] }}</p>
                </div>
            @endif
        </dl>
    </div>
</div>