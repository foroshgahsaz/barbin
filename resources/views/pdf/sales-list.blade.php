<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: dejavusans, sans-serif; font-size: 11pt; color: #1a1a1a; margin: 0; padding: 0; }
        .cover-box { border: 0.4mm solid #e5e7eb; border-radius: 4mm; padding: 18mm 12mm; margin: 4mm 2mm 0; text-align: center; }
        .cover-logo { max-width: 72mm; max-height: 36mm; margin: 0 auto 8mm; }
        .cover-company { font-size: 18pt; font-weight: bold; margin-bottom: 4mm; }
        .cover-list-title { font-size: 13pt; color: #374151; margin-bottom: 8mm; }
        .cover-meta { font-size: 11pt; line-height: 1.7; color: #4b5563; }
        .catalog-grid { width: 100%; border-collapse: collapse; }
        .catalog-grid > tbody > tr > td { width: 50%; vertical-align: top; padding: 3mm 3mm 5mm; }
        .product-card { width: 100%; border-collapse: collapse; border: 0.35mm solid #d1d5db; background: #ffffff; }
        .product-card .photo-cell { background: #f8f9fa; text-align: center; vertical-align: middle; height: 62mm; padding: 3mm; }
        .product-card .photo { max-height: 56mm; max-width: 85mm; }
        .product-card .title-cell { text-align: center; font-weight: bold; font-size: 10.5pt; line-height: 1.55; padding: 4mm 4mm 2mm; min-height: 16mm; }
        .product-card .meta-cell { padding: 0 4mm 4mm; font-size: 10pt; }
        .product-card .meta-table { width: 100%; border: none; }
        .product-card .meta-table td { border: none; padding: 0; }
        .no-photo { color: #9ca3af; font-size: 10pt; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    <div class="cover-box">
        @php($logoAbs = $branding['logo_absolute'] ?? null)
        @if($logoAbs && file_exists($logoAbs))
            <img class="cover-logo" src="{{ $logoAbs }}" alt="">
        @endif
        <div class="cover-company">{{ $branding['company_name'] }}</div>
        <div class="cover-list-title">لیست فروش: {{ $salesFile->title }}</div>
        <div class="cover-meta">
            <div>تاریخ: {{ \App\Support\JalaliDate::format(now(), 'Y/m/d', true) }}</div>
            @if(filled($branding['phone']))
                <div>تلفن: {{ \App\Support\JalaliDate::toPersianDigits($branding['phone']) }}</div>
            @endif
            @if(filled($branding['address']))
                <div>آدرس: {{ $branding['address'] }}</div>
            @endif
            @if(filled($branding['website']))
                <div>وب‌سایت: {{ $branding['website'] }}</div>
            @endif
            @if($salesFile->owner)
                <div>مدیر فروش: {{ $salesFile->owner->name }}</div>
            @endif
        </div>
    </div>

    <div class="page-break"></div>

    <table class="catalog-grid">
        @foreach(collect($items)->chunk(2) as $pair)
            <tr>
                @foreach($pair as $item)
                    @php
                        $codeKey = \App\Support\ProductCode::normalize($item->product_code) ?? $item->product_code;
                        $path = $imageMap[$codeKey] ?? null;
                        $title = $item->description ?: $item->product_code;
                        $stock = \App\Support\StockDisplay::quantityForDisplay(
                            $item->stock_quantity !== null ? (float) $item->stock_quantity : null,
                            $item->stock_status,
                        );
                        $price = $item->price !== null
                            ? \App\Support\JalaliDate::toPersianDigits(number_format((float) $item->price, 0))
                            : '—';
                    @endphp
                    <td>
                        <table class="product-card" cellspacing="0" cellpadding="0">
                            <tr>
                                <td class="photo-cell">
                                    @if($path && file_exists($path))
                                        <img class="photo" src="{{ $path }}" alt="">
                                    @else
                                        <span class="no-photo">بدون تصویر</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="title-cell">{{ $title }}</td>
                            </tr>
                            <tr>
                                <td class="meta-cell">
                                    <table class="meta-table" cellspacing="0" cellpadding="0">
                                        <tr>
                                            <td style="text-align: right; width: 50%;">موجودی: {{ \App\Support\JalaliDate::toPersianDigits($stock) }}</td>
                                            <td style="text-align: left; width: 50%; direction: ltr;">قیمت: {{ $price }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                @endforeach
                @if($pair->count() === 1)
                    <td></td>
                @endif
            </tr>
        @endforeach
    </table>
</body>
</html>