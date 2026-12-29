<?php

namespace App\Services\Warehouse;

use App\Support\MpdfTempDir;
use App\Support\Warehouse\LabelPrintConfig;
use App\Support\Warehouse\PeydaRasterFont;
use Mpdf\Mpdf;
use Picqer\Barcode\BarcodeGeneratorPNG;

/**
 * PDF برای چاپ از درایور Zebra (GK888t): هر صفحه = یک لیبل 100×60 mm.
 * Layout مطابق نمونه انبار: بارکد → شرح فارسی → QR + سریال/گرید → متن پایین.
 */
class CartonLabelThermalPdfGenerator
{
    public function __construct(
        private BarcodeLabelSettingsService $settings,
    ) {}

    /**
     * @param  list<array{serial: string, product_code: string, description: ?string, warehouse_name: string, receipt_number: ?string, received_at: string}>  $labels
     */
    public function renderPdfBinary(array $labels): string
    {
        if ($labels === []) {
            throw new \InvalidArgumentException('برچسبی برای PDF نیست.');
        }

        $widthMm = LabelPrintConfig::float('width_mm', 100);
        $heightMm = LabelPrintConfig::float('height_mm', 60);
        $cfg = $this->settings->get();
        $fields = $cfg['fields'];
        $qualityLine = LabelPrintConfig::string('quality_line', 'H.T - GRADE A');
        $warrantyLine = LabelPrintConfig::string(
            'warranty_line_fa',
            'برای فعال سازی خدمات پس از فروش رمزینه را اسکن کنید',
        );

        $persianFont = $this->resolvePersianFontFamily();
        $qrSize = $this->qrMpdfSize();
        $qrMaxMm = $this->qrMaxWidthMm();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => [$widthMm, $heightMm],
            'margin_left' => 2,
            'margin_right' => 2,
            'margin_top' => 1.2,
            'margin_bottom' => 1.2,
            'default_font' => $persianFont,
            'directionality' => 'rtl',
            'autoLangToFont' => true,
            'autoScriptToLang' => true,
            'tempDir' => MpdfTempDir::path(),
        ]);

        $mpdf->SetAutoPageBreak(false);
        $mpdf->shrink_tables_to_fit = 1;

        $this->registerPersianFontIfNeeded($mpdf, $persianFont);

        $generator = new BarcodeGeneratorPNG;
        $mpdf->WriteHTML($this->stylesHtml($persianFont, $qrMaxMm), \Mpdf\HTMLParserMode::HEADER_CSS);

        foreach ($labels as $index => $label) {
            if ($index > 0) {
                $mpdf->AddPage();
            }
            $mpdf->WriteHTML(
                $this->labelHtml($label, $fields, $generator, $qualityLine, $warrantyLine, $qrSize),
                \Mpdf\HTMLParserMode::HTML_BODY,
            );
        }

        return $mpdf->Output('', 'S');
    }

    /**
     * همان «بزرگنمایی QR» ادمین (^BQ mag 1–10) → اندازهٔ تگ QR در mPDF.
     */
    private function qrMpdfSize(): float
    {
        $mag = max(1, min(10, LabelPrintConfig::int('qr_mag', 7)));

        return round(0.48 + $mag * 0.135, 2);
    }

    private function qrMaxWidthMm(): float
    {
        $mag = max(1, min(10, LabelPrintConfig::int('qr_mag', 7)));

        return round(11.0 + $mag * 1.45, 1);
    }

    private function resolvePersianFontFamily(): string
    {
        $path = PeydaRasterFont::resolveTtfPath();
        if ($path !== null && str_contains($path, 'Peyda')) {
            return 'barbinpeyda';
        }

        return 'dejavusans';
    }

    private function registerPersianFontIfNeeded(Mpdf $mpdf, string $family): void
    {
        if ($family !== 'barbinpeyda') {
            return;
        }

        $ttf = PeydaRasterFont::resolveTtfPath();
        if ($ttf === null || ! is_file($ttf)) {
            return;
        }

        $mpdf->fontdata['barbinpeyda'] = [
            'R' => $ttf,
            'B' => $ttf,
        ];
        $mpdf->available_unifonts[] = 'barbinpeyda';
    }

    private function stylesHtml(string $persianFont, float $qrMaxMm): string
    {
        $fa = e($persianFont);
        $qrMm = e((string) $qrMaxMm);

        return <<<CSS
.label-wrap {
    width: 100%;
    text-align: center;
    direction: rtl;
    page-break-inside: avoid;
    overflow: hidden;
}
.bc-img { width: 97%; max-height: 10mm; margin: 0 auto 0.6mm auto; display: block; }
.desc { font-family: {$fa}, dejavusans; font-size: 8.5pt; font-weight: bold; line-height: 1.18; margin: 0 0 1.2mm 0; text-align: center; }
.mid { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 0; direction: ltr; }
.mid td { vertical-align: middle; padding: 0; }
.qr-col { width: 40%; text-align: center; }
.qr-col img { max-width: {$qrMm}mm !important; max-height: {$qrMm}mm !important; height: auto !important; width: auto !important; margin: 0 auto; }
.meta-col { width: 60%; text-align: left; direction: ltr; padding-left: 2mm !important; }
.meta-serial { font-family: dejavuserif, serif; font-size: 10pt; font-weight: bold; line-height: 1.15; margin: 0 0 2.2mm 0; }
.meta-grade { font-family: dejavuserif, serif; font-size: 10pt; font-weight: bold; line-height: 1.15; margin: 0; }
.warranty { font-family: {$fa}, dejavusans; font-size: 7.5pt; font-weight: bold; text-align: center; direction: rtl; margin-top: 0.8mm; line-height: 1.2; }
CSS;
    }

    /**
     * @param  array<string, mixed>  $label
     * @param  array<string, bool>  $fields
     */
    private function labelHtml(
        array $label,
        array $fields,
        BarcodeGeneratorPNG $generator,
        string $qualityLine,
        string $warrantyLine,
        float $qrSize,
    ): string {
        $serial = (string) $label['serial'];
        $png = base64_encode($generator->getBarcode($serial, $generator::TYPE_CODE_128, 2.35, 52));

        $qrSizeAttr = e((string) $qrSize);

        $html = '<div class="label-wrap">';
        $html .= '<img class="bc-img" src="data:image/png;base64,'.$png.'" alt="" />';

        if (! empty($fields['show_description']) && filled($label['description'] ?? null)) {
            $html .= '<div class="desc">'.e(mb_strimwidth((string) $label['description'], 0, 88, '…', 'UTF-8')).'</div>';
        }

        $html .= '<table class="mid"><tr>';
        $html .= '<td class="qr-col"><barcode code="'.e($serial).'" type="QR" size="'.$qrSizeAttr.'" error="M" disableborder="1" /></td>';
        $html .= '<td class="meta-col">';
        if (! empty($fields['show_serial'])) {
            $html .= '<div class="meta-serial">'.e($serial).'</div>';
        }
        $html .= '<div class="meta-grade">'.e($qualityLine).'</div>';
        $html .= '</td></tr></table>';
        $html .= '<div class="warranty">'.e($warrantyLine).'</div>';
        $html .= '</div>';

        return $html;
    }
}