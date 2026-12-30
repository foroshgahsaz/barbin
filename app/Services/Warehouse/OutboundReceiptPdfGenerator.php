<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Models\WarehouseOutboundLine;
use App\Models\WarehouseOutboundReceipt;
use App\Support\JalaliDate;
use App\Support\MpdfTempDir;
use Mpdf\Mpdf;

class OutboundReceiptPdfGenerator
{
    public function render(WarehouseOutboundReceipt $receipt): string
    {
        $receipt->load(['warehouse', 'lines', 'cartonUnits']);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavusans',
            'directionality' => 'rtl',
            'autoLangToFont' => true,
            'autoScriptToLang' => true,
            'tempDir' => MpdfTempDir::path(),
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 14,
        ]);

        $mpdf->SetTitle('حواله خروج '.$receipt->receipt_number);
        $mpdf->WriteHTML($this->html($receipt));

        return $mpdf->Output('', 'S');
    }

    private function html(WarehouseOutboundReceipt $receipt): string
    {
        $rows = '';
        $totalSmall = 0;
        $totalLarge = 0;
        $totalSingle = 0;
        $totalCartons = 0;
        $totalShort = 0;

        foreach ($receipt->lines as $line) {
            $counts = $this->countsForLine($receipt, $line);
            $issued = $counts['small'] + $counts['large'] + $counts['single'];
            $planned = (int) $line->quantity_expected;
            $short = $receipt->lines_planned ? max(0, $planned - $issued) : 0;

            $totalSmall += $counts['small'];
            $totalLarge += $counts['large'];
            $totalSingle += $counts['single'];
            $totalCartons += $issued;
            $totalShort += $short;

            $rows .= '<tr>'
                .'<td>'.e($line->product_code).'</td>'
                .'<td>'.e($line->description ?: '—').'</td>'
                .'<td>'.$this->fa($counts['small']).'</td>'
                .'<td>'.$this->fa($counts['large']).'</td>'
                .'<td>'.$this->fa($counts['single']).'</td>'
                .'<td>'.$this->fa($issued).'</td>'
                .'<td>'.($receipt->lines_planned ? $this->fa($planned) : '—').'</td>'
                .'<td>'.($receipt->lines_planned ? $this->fa($short) : '—').'</td>'
                .'</tr>';
        }

        if ($rows === '') {
            $rows = '<tr><td colspan="8">کارتنی روی این حواله نیست.</td></tr>';
        }

        $issuedAt = $receipt->shipped_at ?? now();

        return '<html><head><meta charset="utf-8"><style>
            body { font-family: dejavusans, sans-serif; direction: rtl; font-size: 11pt; color: #111; }
            h1 { font-size: 16pt; margin: 0 0 8px 0; }
            .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
            .meta td { padding: 4px 6px; vertical-align: top; }
            table.items { width: 100%; border-collapse: collapse; }
            table.items th, table.items td { border: 1px solid #444; padding: 6px 4px; text-align: center; }
            table.items th { background: #f3f4f6; }
            .totals { margin-top: 10px; }
            .sign { width: 100%; margin-top: 36px; border-collapse: collapse; }
            .sign td { width: 50%; height: 90px; vertical-align: top; padding: 8px; }
            .note { margin-top: 8px; font-size: 10pt; }
        </style></head><body>
            <h1>حواله خروج انبار</h1>
            <table class="meta">
                <tr><td>شماره حواله: <strong>'.e($receipt->receipt_number).'</strong></td><td>تاریخ صدور: '.e(JalaliDate::format($issuedAt, 'Y/m/d H:i')).'</td></tr>
                <tr><td>انبار مبدأ: '.e($receipt->warehouse?->name ?? '—').'</td><td>مقصد: '.e($receipt->destination ?: '—').'</td></tr>
                <tr><td>راننده: '.e($receipt->driver_name ?: '—').'</td><td>شماره ماشین: '.e($receipt->vehicle_plate ?: '—').'</td></tr>
            </table>
            <table class="items">
                <thead>
                    <tr>
                        <th>کد</th>
                        <th>شرح</th>
                        <th>کارتن کوچک</th>
                        <th>کارتن بزرگ</th>
                        <th>تک‌کارتن</th>
                        <th>جمع کارتن</th>
                        <th>برنامه</th>
                        <th>کسری</th>
                    </tr>
                </thead>
                <tbody>'.$rows.'</tbody>
            </table>
            <p class="totals">جمع کارتن خروجی: <strong>'.$this->fa($totalCartons).'</strong>
                — کوچک '.$this->fa($totalSmall).'، بزرگ '.$this->fa($totalLarge).'، تک '.$this->fa($totalSingle).'
                '.($receipt->lines_planned ? '— کسری '.$this->fa($totalShort) : '').'
            </p>
            '.($receipt->notes ? '<p class="note">یادداشت: '.e($receipt->notes).'</p>' : '').'
            <table class="sign">
                <tr>
                    <td>امضای انباردار:<br><br>نام و امضا</td>
                    <td>امضای راننده:<br><br>نام و امضا</td>
                </tr>
            </table>
        </body></html>';
    }

    /**
     * @return array{small: int, large: int, single: int}
     */
    private function countsForLine(WarehouseOutboundReceipt $receipt, WarehouseOutboundLine $line): array
    {
        $units = $receipt->cartonUnits->where('product_code', $line->product_code);

        if ($receipt->status?->value === 'completed') {
            $units = $units->where('status', CartonUnitStatus::Shipped);
        }

        return [
            'small' => $units->where('half_role', CartonHalfRole::Small)->count(),
            'large' => $units->where('half_role', CartonHalfRole::Large)->count(),
            'single' => $units->where('half_role', CartonHalfRole::Single)->count(),
        ];
    }

    private function fa(int $value): string
    {
        return strtr((string) $value, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }
}
