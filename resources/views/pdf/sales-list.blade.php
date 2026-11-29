<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: dejavusans, sans-serif; font-size: 10pt; color: #1a1a1a; margin: 0; padding: 0; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    <table width="100%" cellpadding="12" cellspacing="0" style="border: 0.4mm solid #e5e7eb;">
        <tr>
            <td align="center" style="text-align: center;">
                @if(filled($branding['logo_absolute'] ?? null) && file_exists($branding['logo_absolute']))
                    <img src="{{ $branding['logo_absolute'] }}" width="140" style="margin-bottom: 8mm;">
                @endif
                <div style="font-size: 16pt; font-weight: bold; margin-bottom: 4mm;">{{ $branding['company_name'] }}</div>
                <div style="font-size: 12pt; color: #374151; margin-bottom: 6mm;">لیست فروش: {{ $salesFile->title }}</div>
                <div style="font-size: 10pt; line-height: 1.7; color: #4b5563;">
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
            </td>
        </tr>
    </table>

    <div class="page-break"></div>

    <table width="100%" cellpadding="4" cellspacing="0">
        @foreach($cardRows as $pair)
            <tr>
                @foreach($pair as $card)
                    <td width="50%" valign="top" style="width: 50%; vertical-align: top; padding: 3mm;">
                        <table width="100%" cellpadding="0" cellspacing="0" style="border: 0.35mm solid #d1d5db;">
                            <tr>
                                <td align="center" valign="middle" style="background-color: #f8f9fa; height: 118px; text-align: center; vertical-align: middle; padding: 4px;">
                                    @if(filled($card['path']) && file_exists($card['path']))
                                        <img src="{{ $card['path'] }}" width="{{ $imgW }}" style="max-width: {{ $imgW }}px; max-height: {{ $imgH }}px;">
                                    @else
                                        <span style="color: #9ca3af; font-size: 9pt;">بدون تصویر</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td align="center" style="text-align: center; font-weight: bold; font-size: 9.5pt; line-height: 1.45; padding: 6px 8px 4px; height: 46px; vertical-align: top;">
                                    {{ $card['title'] }}
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 0 8px 8px;">
                                    <table width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td align="right" width="50%" style="font-size: 9.5pt; text-align: right;">موجودی: {{ $card['stock'] }}</td>
                                            <td align="left" width="50%" style="font-size: 9.5pt; text-align: left; direction: ltr;">قیمت: {{ $card['price'] }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                @endforeach
                @if(count($pair) === 1)
                    <td width="50%" style="width: 50%;"></td>
                @endif
            </tr>
        @endforeach
    </table>
</body>
</html>