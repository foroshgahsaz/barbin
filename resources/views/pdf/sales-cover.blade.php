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
<div style="page-break-after: always;"></div>