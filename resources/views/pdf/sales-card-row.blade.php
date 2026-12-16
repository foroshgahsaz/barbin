<tr>
    @foreach($pair as $card)
        <td width="50%" valign="top" style="width: 50%; vertical-align: top; padding: 3mm;">
            <table dir="rtl" width="100%" cellpadding="0" cellspacing="0" style="border: 0.35mm solid #e5e5e5; direction: rtl;">
                <tr>
                    <td align="center" valign="middle" style="background-color: #f8f9fa; min-height: 200px; height: {{ $imgH + 16 }}px; text-align: center; vertical-align: middle; padding: 6px;">
                        @if(filled($card['image_path'] ?? null) && file_exists($card['image_path']))
                            @php
                                $layout = $card['image_layout'] ?? null;
                            @endphp
                            @if($layout)
                                <img src="{{ $card['image_path'] }}" width="{{ $layout['width_mm'] }}mm" height="{{ $layout['height_mm'] }}mm" dpi="{{ $layout['dpi'] }}" style="max-width: 100%; margin: 0 auto;">
                            @else
                                <img src="{{ $card['image_path'] }}" width="{{ $imgW }}" style="max-width: 100%; margin: 0 auto;">
                            @endif
                        @else
                            <span style="color: #9ca3af; font-size: 9pt;">بدون تصویر</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td align="center" style="text-align: center; font-weight: bold; font-size: 11pt; line-height: 1.45; padding: 8px 8px 6px; color: #806b45;">
                        {{ $card['title'] }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 0 6px 8px;">
                        <table dir="rtl" width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse; direction: rtl; text-align: center; font-size: 9pt;">
                            <thead>
                                <tr>
                                    <th style="background-color: #806b45; color: #ffffff; padding: 8px 4px; border: 1px solid #e5e5e5; font-weight: bold;">ردیف</th>
                                    <th style="background-color: #806b45; color: #ffffff; padding: 8px 4px; border: 1px solid #e5e5e5; font-weight: bold;">تعداد پارچه</th>
                                    <th style="background-color: #806b45; color: #ffffff; padding: 8px 4px; border: 1px solid #e5e5e5; font-weight: bold;">تعداد نفرات</th>
                                    @if(!empty($showPrice))
                                        <th style="background-color: #806b45; color: #ffffff; padding: 8px 4px; border: 1px solid #e5e5e5; font-weight: bold;">قیمت (ریال)</th>
                                    @endif
                                    @if(!empty($showStock))
                                        <th style="background-color: #806b45; color: #ffffff; padding: 8px 4px; border: 1px solid #e5e5e5; font-weight: bold;">موجودی</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($card['variants'] as $variant)
                                    @php
                                        $rowBg = $loop->iteration % 2 === 0 ? '#f9f7f3' : '#ffffff';
                                        $rowNum = \App\Support\JalaliDate::toPersianDigits((string) $loop->iteration);
                                    @endphp
                                    <tr>
                                        <td style="padding: 8px 4px; border: 1px solid #e5e5e5; background-color: {{ $rowBg }}; text-align: center;">{{ $rowNum }}</td>
                                        <td style="padding: 8px 4px; border: 1px solid #e5e5e5; background-color: {{ $rowBg }}; text-align: center;">{{ $variant['pieces'] }} پارچه</td>
                                        <td style="padding: 8px 4px; border: 1px solid #e5e5e5; background-color: {{ $rowBg }}; text-align: center;">{{ $variant['persons'] }} نفره</td>
                                        @if(!empty($showPrice))
                                            <td dir="ltr" style="padding: 8px 4px; border: 1px solid #e5e5e5; background-color: {{ $rowBg }}; text-align: center; color: #218838; font-weight: bold; font-family: dejavusans, sans-serif; unicode-bidi: embed;">{{ $variant['price'] ?? '—' }}</td>
                                        @endif
                                        @if(!empty($showStock))
                                            <td style="padding: 8px 4px; border: 1px solid #e5e5e5; background-color: {{ $rowBg }}; text-align: center; font-weight: bold;">{{ $variant['stock'] ?? '—' }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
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