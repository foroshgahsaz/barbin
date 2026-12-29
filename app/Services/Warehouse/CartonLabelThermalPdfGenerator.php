<?php

namespace App\Services\Warehouse;

use App\Support\MpdfTempDir;
use App\Support\Warehouse\LabelPrintConfig;
use Mpdf\Mpdf;
use Picqer\Barcode\BarcodeGeneratorPNG;

/**
 * PDF برای چاپ از درایور Zebra (GK888t): هر صفحه = یک لیبل 100×60 mm.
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
        $qualityLine = LabelPrintConfig::string('quality_line', 'H.T  GRADE A');
        $warrantyLine = LabelPrintConfig::string('warranty_line_fa', 'برای فعال سازی گارانتی رمزینه را اسکن کنید');

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => [$widthMm, $heightMm],
            'margin_left' => 2.5,
            'margin_right' => 2.5,
            'margin_top' => 2,
            'margin_bottom' => 2,
            'default_font' => 'dejavusans',
            'directionality' => 'rtl',
            'autoLangToFont' => true,
            'autoScriptToLang' => true,
            'tempDir' => MpdfTempDir::path(),
        ]);

        $generator = new BarcodeGeneratorPNG;
        $mpdf->WriteHTML($this->stylesHtml(), \Mpdf\HTMLParserMode::HEADER_CSS);

        foreach ($labels as $index => $label) {
            if ($index > 0) {
                $mpdf->AddPage();
            }
            $mpdf->WriteHTML(
                $this->labelHtml($label, $fields, $generator, $qualityLine, $warrantyLine),
                \Mpdf\HTMLParserMode::HTML_BODY,
            );
        }

        return $mpdf->Output('', 'S');
    }

    private function stylesHtml(): string
    {
        return <<<'CSS'
.label-wrap { width: 100%; font-size: 8pt; line-height: 1.25; text-align: center; }
.bc-img { width: 94%; max-height: 14mm; margin: 0 auto 1mm auto; display: block; }
.serial { font-family: dejavusansmono, monospace; direction: ltr; font-size: 9pt; font-weight: bold; margin: 0 0 1.5mm 0; }
.desc { font-size: 8.5pt; font-weight: 600; margin: 0 0 2mm 0; }
.bottom { width: 100%; border-collapse: collapse; margin-top: 1mm; }
.bottom td { vertical-align: top; padding: 0; }
.qr-col { width: 38%; text-align: center; }
.meta-col { width: 62%; text-align: left; direction: ltr; padding-left: 2mm !important; }
.grade { font-size: 11pt; font-weight: bold; margin-top: 4mm; }
.warranty { font-size: 7.5pt; text-align: right; direction: rtl; margin-top: 2mm; }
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
    ): string {
        $serial = (string) $label['serial'];
        $png = base64_encode($generator->getBarcode($serial, $generator::TYPE_CODE_128, 2.2, 52));

        $html = '<div class="label-wrap">';
        $html .= '<img class="bc-img" src="data:image/png;base64,'.$png.'" alt="" />';
        $html .= '<div class="serial">'.e($serial).'</div>';

        if (! empty($fields['show_description']) && filled($label['description'] ?? null)) {
            $html .= '<div class="desc">'.e(mb_strimwidth((string) $label['description'], 0, 80, '…', 'UTF-8')).'</div>';
        }

        $html .= '<table class="bottom"><tr>';
        $html .= '<td class="qr-col"><barcode code="'.e($serial).'" type="QR" size="1.15" error="M" disableborder="1" /></td>';
        $html .= '<td class="meta-col"><div class="grade">'.e($qualityLine).'</div></td>';
        $html .= '</tr></table>';
        $html .= '<div class="warranty">'.e($warrantyLine).'</div>';
        $html .= '</div>';

        return $html;
    }
}