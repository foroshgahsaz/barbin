<tr>
    @foreach($pair as $card)
        <td width="50%" valign="top" style="width: 50%; vertical-align: top; padding: 3mm;">
            <table width="100%" cellpadding="0" cellspacing="0" style="border: 0.35mm solid #d1d5db;">
                <tr>
                    <td align="center" valign="middle" style="background-color: #f8f9fa; height: 118px; text-align: center; vertical-align: middle; padding: 4px;">
                        @if(filled($card['image_path'] ?? null) && file_exists($card['image_path']))
                            <img src="{{ $card['image_path'] }}" width="{{ $imgW }}" style="max-width: {{ $imgW }}px; max-height: {{ $imgH }}px;">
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