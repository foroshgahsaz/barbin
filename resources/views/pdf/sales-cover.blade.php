@php
    $perRow = (int) ($branding['partner_logos_per_row'] ?? 4);
    $mainLogoW = (int) ($branding['cover_main_logo_width'] ?? 280);
    $partnerLogoW = (int) ($branding['cover_partner_logo_width'] ?? 104);
    $partnerRows = array_chunk($branding['partner_logos_absolute'] ?? [], $perRow);
@endphp
<table dir="rtl" width="100%" cellpadding="12" cellspacing="0" style="border: 0.4mm solid #e5e7eb; direction: rtl;">
    <tr>
        <td align="center" style="text-align: center;">
            @if(filled($branding['logo_absolute'] ?? null) && file_exists($branding['logo_absolute']))
                <img src="{{ $branding['logo_absolute'] }}" width="{{ $mainLogoW }}" style="max-width: {{ $mainLogoW }}px; margin-bottom: 5mm;">
            @endif

            @if(count($partnerRows) > 0)
                <table dir="rtl" width="95%" cellpadding="0" cellspacing="0" style="margin: 0 auto 6mm; direction: rtl;">
                    @foreach($partnerRows as $row)
                        <tr>
                            @foreach($row as $partnerLogo)
                                @if(filled($partnerLogo) && file_exists($partnerLogo))
                                    <td align="center" valign="middle" width="{{ (int) floor(100 / $perRow) }}%" style="text-align: center; vertical-align: middle; padding: 2mm;">
                                        <img src="{{ $partnerLogo }}" width="{{ $partnerLogoW }}" style="max-height: {{ (int) round($partnerLogoW * 0.8) }}px;">
                                    </td>
                                @endif
                            @endforeach
                            @for($i = count($row); $i < $perRow; $i++)
                                <td width="{{ (int) floor(100 / $perRow) }}%"></td>
                            @endfor
                        </tr>
                    @endforeach
                </table>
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