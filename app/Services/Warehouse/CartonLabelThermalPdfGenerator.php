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

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => [$widthMm, $heightMm],
            'margin_left' => 2,
            'margin_right' => 2,
            'margin_top' => 1.5,
            'margin_bottom' => 1.5,
            'default_font' => $persianFont,
            'directionality' => 'rtl',
            'autoLangToFont' => true,
            'autoScriptToLang' => true,
            'tempDir' => MpdfTempDir::path(),
        ]);

        $this->registerPersianFontIfNeeded($mpdf, $persianFont);

        $generator = new BarcodeGeneratorPNG;
        $mpdf->WriteHTML($this->stylesHtml($persianFont), \Mpdf\HTMLParserMode::HEADER_CSS);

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

    private function stylesHtml(string $persianFont): string
    {
        $fa = e($persianFont);

        return <<<CSS
.label-wrap { width: 100%; text-align: center; direction: rtl; }
.bc-img { width: 97%; max-height: 11.5mm; margin: 0 auto 0.8mm auto; display: block; }
.desc { font-family: {$fa}, dejavusans; font-size: 9pt; font-weight: bold; line-height: 1.22; margin: 0 0 1.8mm 0; text-align: center; }
.mid { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 0; }
.mid td { vertical-align: middle; padding: 0; }
.qr-col { width: 41%; text-align: center; }
.meta-col { width: 59%; text-align: left; direction: ltr; padding-left: 2.5mm !important; }
.meta-serial { font-family: dejavuserif, serif; font-size: 10.5pt; font-weight: bold; line-height: 1.2; margin: 0 0 2.8mm 0; }
.meta-grade { font-family: dejavuserif, serif; font-size: 10.5pt; font-weight: bold; line-height: 1.2; margin: 0; }
.warranty { font-family: {$fa}, dejavusans; font-size: 7.8pt; font-weight: bold; text-align: center; direction: rtl; margin-top: 1.2mm; line-height: 1.25; }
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
        $png = base64_encode($generator->getBarcode($serial, $generator::TYPE_CODE_128, 2.35, 56));

        $html = '<div class="label-wrap">';
        $html .= '<img class="bc-img" src="data:image/png;base64,'.$png.'" alt="" />';

        if (! empty($fields['show_description']) && filled($label['description'] ?? null)) {
            $html .= '<div class="desc">'.e(mb_strimwidth((string) $label['description'], 0, 88, '…', 'UTF-8')).'</div>';
        }

        $html .= '<table class="mid"><tr>';
        $html .= '<td class="qr-col"><barcode code="'.e($serial).'" type="QR" size="1.42" error="M" disableborder="1" /></td>';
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