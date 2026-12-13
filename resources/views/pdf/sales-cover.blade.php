@php
    $perRow = (int) ($branding['partner_logos_per_row'] ?? 4);
    $mainLogoW = (int) ($branding['cover_main_logo_width'] ?? 280);
    $partnerLogoW = (int) ($branding['cover_partner_logo_width'] ?? 104);
    $partnerLogos = array_values(array_filter(
        $branding['partner_logos_absolute'] ?? [],
        fn ($path) => filled($path) && file_exists($path),
    ));
    $partnerRows = array_chunk($partnerLogos, $perRow);
    $coverHeightMm = (int) ($branding['cover_content_height_mm'] ?? 265);
    $hasMainLogo = filled($branding['logo_absolute'] ?? null) && file_exists($branding['logo_absolute']);
    $hasLogos = $hasMainLogo || $partnerRows !== [];
@endphp
<table dir="rtl" width="100%" cellpadding="0" cellspacing="0" style="border: none; direction: rtl;">
    <tr>
        <td align="center" valign="middle" style="height: {{ $coverHeightMm }}mm; text-align: center; vertical-align: middle; padding: 0;">
            @if($hasLogos)
                <table dir="rtl" cellpadding="0" cellspacing="0" style="margin: 0 auto; border: none; direction: rtl;">
                    <tr>
                        <td align="center" style="text-align: center; padding: 0;">
                            @if($hasMainLogo)
                                <img src="{{ $branding['logo_absolute'] }}" width="{{ $mainLogoW }}" style="max-width: {{ $mainLogoW }}px; margin: 0 auto 8mm; display: block;">
                            @endif

                            @if(count($partnerRows) > 0)
                                <table dir="rtl" cellpadding="0" cellspacing="0" style="margin: 0 auto; border: none; direction: rtl;">
                                    @foreach($partnerRows as $row)
                                        <tr>
                                            @foreach($row as $partnerLogo)
                                                <td align="center" valign="middle" style="text-align: center; vertical-align: middle; padding: 3mm 4mm;">
                                                    <img src="{{ $partnerLogo }}" width="{{ $partnerLogoW }}" style="max-height: {{ (int) round($partnerLogoW * 0.85) }}px; display: block; margin: 0 auto;">
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </table>
                            @endif
                        </td>
                    </tr>
                </table>
            @endif
        </td>
    </tr>
</table>
<div style="page-break-after: always;"></div>