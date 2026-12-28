@php
    /** @var array<string, mixed> $result */
    $statusBadge = function (?string $status): array {
        return match ($status) {
            'in_stock' => ['label' => 'در انبار', 'class' => 'bg-emerald-500 text-white shadow-emerald-500/30'],
            'shipped' => ['label' => 'خارج شده', 'class' => 'bg-rose-500 text-white shadow-rose-500/30'],
            'void' => ['label' => 'باطل', 'class' => 'bg-gray-500 text-white shadow-gray-500/30'],
            default => ['label' => $status ?? '—', 'class' => 'bg-amber-500 text-white shadow-amber-500/30'],
        };
    };
    $badge = $statusBadge($result['status'] ?? null);
    $badge['label'] = $result['status_fa'] ?? $badge['label'];
@endphp

<article class="barbin-carton-card overflow-hidden rounded-3xl bg-white shadow-xl shadow-amber-500/10 ring-1 ring-gray-200/80 dark:bg-gray-900 dark:ring-white/10">
    <div class="relative bg-gradient-to-br from-gray-900 via-gray-800 to-amber-900 px-6 pb-8 pt-6 text-white">
        <div class="absolute inset-0 opacity-30" style="background-image: radial-gradient(circle at 20% 20%, rgba(251,191,36,.35), transparent 45%), radial-gradient(circle at 80% 0%, rgba(16,185,129,.25), transparent 40%);"></div>
        <div class="relative flex flex-wrap items-start justify-between gap-3">
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold shadow-lg {{ $badge['class'] }}">
                {{ $badge['label'] }}
            </span>
            <span class="rounded-xl bg-white/10 px-3 py-1 font-mono text-sm backdrop-blur" dir="ltr">
                {{ $result['product_code'] }}
            </span>
        </div>

        @if (! empty($result['barcode_data_uri']))
            <div class="relative mt-5 rounded-2xl bg-white px-4 py-4 text-center shadow-lg">
                <img src="{{ $result['barcode_data_uri'] }}" alt="" class="mx-auto max-h-14 w-full max-w-md object-contain" />
                <p class="mt-2 font-mono text-sm tracking-wider text-gray-600" dir="ltr">{{ $result['serial'] }}</p>
            </div>
        @else
            <p class="relative mt-4 font-mono text-sm text-amber-100" dir="ltr">{{ $result['serial'] ?? '—' }}</p>
        @endif
    </div>

    <div class="space-y-4 p-6">
        <h3 class="text-xl font-extrabold leading-snug text-gray-900 dark:text-white">
            {{ $result['description'] ?? 'بدون شرح' }}
        </h3>

        <dl class="grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-2xl bg-amber-500/10 p-3.5 ring-1 ring-amber-500/15 dark:bg-amber-500/5">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">نوع کارتن</dt>
                <dd class="mt-1 text-base font-bold text-gray-900 dark:text-gray-100">{{ $result['half_role'] }}</dd>
            </div>
            <div class="rounded-2xl bg-sky-500/10 p-3.5 ring-1 ring-sky-500/15 dark:bg-sky-500/5">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">انبار فعلی</dt>
                <dd class="mt-1 text-base font-bold text-gray-900 dark:text-gray-100">{{ $result['warehouse'] }}</dd>
            </div>
            @if (! empty($result['content_status_fa']))
                <div class="col-span-2 rounded-2xl bg-violet-500/10 p-3.5 ring-1 ring-violet-500/15 dark:bg-violet-500/5">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">محتوای کارتن</dt>
                    <dd class="mt-1 text-base font-bold text-gray-900 dark:text-gray-100">{{ $result['content_status_fa'] }}</dd>
                </div>
            @endif
            <div class="col-span-2 rounded-2xl bg-gray-50 p-3.5 ring-1 ring-gray-200/80 dark:bg-gray-800/50 dark:ring-gray-700">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">ورود به انبار</dt>
                <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">
                    {{ $result['received_at'] }}
                    @if (! empty($result['inbound_receipt']))
                        <span class="mr-1 font-mono text-xs text-gray-500">· {{ $result['inbound_receipt'] }}</span>
                    @endif
                </dd>
            </div>
            @if (! empty($result['shipped_at']) && $result['shipped_at'] !== '—')
                <div class="col-span-2 rounded-2xl bg-rose-500/10 p-3.5 ring-1 ring-rose-500/15">
                    <dt class="text-xs text-rose-700/80 dark:text-rose-300/80">خروج</dt>
                    <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">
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
                <div class="col-span-2 rounded-2xl bg-violet-500/15 p-3.5 ring-1 ring-violet-500/25">
                    <dt class="text-xs text-violet-700 dark:text-violet-300">گارانتی فعال</dt>
                    <dd class="mt-1 font-mono text-lg font-bold text-violet-900 dark:text-violet-100">{{ $result['warranty_code'] }}</dd>
                    <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">{{ $result['warranty_activated_at'] }}</p>
                </div>
            @endif
        </dl>
    </div>
</article>