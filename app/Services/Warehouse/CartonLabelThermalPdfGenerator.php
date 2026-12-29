<?php

namespace App\Services\Warehouse;

use App\Support\MpdfTempDir;
use App\Support\Warehouse\LabelPrintConfig;
use App\Support\Warehouse\PeydaRasterFont;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\QrCode\Output\Mpdf as QrOutput;
use Mpdf\QrCode\QrCode;
use Picqer\Barcode\BarcodeGeneratorPNG;
use ReflectionProperty;

/**
 * PDF برای چاپ از درایور Zebra (GK888t): هر صفحه = یک لیبل 100×60 mm.
 * همهٔ اجزا با مختصات ثابت (mm) و دقیقاً مطابق نمونهٔ انبار چیده می‌شوند.
 */
class CartonLabelThermalPdfGenerator
{
    /** مختصات زیر بر حسب لیبل مرجع 100×60 است و با اندازهٔ تنظیم‌شده مقیاس می‌شود. */
    private const BASE_W = 100.0;

    private const BASE_H = 60.0;

    /** عرض هر ماژول بارکد: ۳ نقطه در 203dpi. */
    private const BAR_MODULE_MM = 0.375;

    /** اندازهٔ QR مرجع (mm) وقتی qr_mag = 7 در ادمین است. */
    private const QR_SIDE_MM_AT_MAG_7 = 25.5;

    private const QR_REF_MAG = 7;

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
        $sx = $widthMm / self::BASE_W;
        $sy = $heightMm / self::BASE_H;
        $qrScale = $this->qrMagScale();
        $qrSide = self::QR_SIDE_MM_AT_MAG_7 * min($sx, $sy) * $qrScale;

        $fields = $this->settings->get()['fields'];
        $qualityLine = LabelPrintConfig::string('quality_line', 'H.T - GRADE A');
        $warrantyLine = LabelPrintConfig::string(
            'warranty_line_fa',
            'برای فعال سازی خدمات پس از فروش رمزینه را اسکن کنید',
        );

        [$mpdf, $faFont] = $this->makeMpdf($widthMm, $heightMm);
        $generator = new BarcodeGeneratorPNG;

        foreach (array_values($labels) as $index => $label) {
            // mPDF تا اولین AddPage صفحه‌ای ندارد؛ بدون آن، بارکد لیبل اول بیرون از صفحه نوشته می‌شود.
            $mpdf->AddPage();

            $serial = (string) $label['serial'];

            $this->drawBarcode($mpdf, $generator, $serial, $index, $widthMm, 1.0 * $sy, 14.8 * $sy);

            if (! empty($fields['show_description']) && filled($label['description'] ?? null)) {
                $desc = mb_strimwidth((string) $label['description'], 0, 88, '…', 'UTF-8');
                $this->drawLine($mpdf, $desc, $faFont, true, 50.8 * $sx, 20.7 * $sy, 94.5 * $sx, 15.0 * $sy);
            }

            $qr = new QrCode($serial, QrCode::ERROR_CORRECTION_MEDIUM);
            $qr->disableBorder();
            (new QrOutput)->output($qr, $mpdf, 2.7 * $sx, 27.0 * $sy, $qrSide);

            if (! empty($fields['show_serial'])) {
                $this->drawLine($mpdf, $serial, 'freeserif', false, 63.5 * $sx, 32.4 * $sy, 65.3 * $sx, 24.0 * $sy);
            }

            $this->drawLine($mpdf, $qualityLine, 'freeserif', false, 57.0 * $sx, 47.0 * $sy, 49.0 * $sx, 23.0 * $sy);
            $this->drawLine($mpdf, $warrantyLine, $faFont, true, 50.5 * $sx, 56.7 * $sy, 94.0 * $sx, 12.5 * $sy);
        }

        return $mpdf->Output('', 'S');
    }

    private function qrMagScale(): float
    {
        $mag = max(1, min(10, LabelPrintConfig::int('qr_mag', self::QR_REF_MAG)));

        return $mag / self::QR_REF_MAG;
    }

    /**
     * @return array{0: Mpdf, 1: string}  نمونهٔ mPDF و نام فونت فارسی
     */
    private function makeMpdf(float $widthMm, float $heightMm): array
    {
        $fontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fontData = (new FontVariables)->getDefaults()['fontdata'];
        $faFont = 'dejavusans';

        $ttf = PeydaRasterFont::resolveTtfPath();
        if ($ttf !== null && is_file($ttf) && str_contains($ttf, 'Peyda')) {
            $fontDirs[] = dirname($ttf);
            $fontData['barbinpeyda'] = [
                'R' => basename($ttf),
                'B' => basename($ttf),
                'useOTL' => 0xFF,
                'useKashida' => 75,
            ];
            $faFont = 'barbinpeyda';
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => [$widthMm, $heightMm],
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_header' => 0,
            'margin_footer' => 0,
            'fontDir' => $fontDirs,
            'fontdata' => $fontData,
            'default_font' => $faFont,
            'autoLangToFont' => false,
            'autoScriptToLang' => false,
            'tempDir' => MpdfTempDir::path(),
        ]);
        $mpdf->SetAutoPageBreak(false);

        return [$mpdf, $faFont];
    }

    private function drawBarcode(
        Mpdf $mpdf,
        BarcodeGeneratorPNG $generator,
        string $serial,
        int $index,
        float $pageW,
        float $y,
        float $h,
    ): void {
        $factor = 4;
        $png = $generator->getBarcode($serial, $generator::TYPE_CODE_128, $factor, 200);
        $modules = getimagesizefromstring($png)[0] / $factor;

        $w = min($modules * self::BAR_MODULE_MM, $pageW - 4.0);

        $key = 'bc'.$index;
        $mpdf->imageVars[$key] = $png;
        $mpdf->Image('var:'.$key, ($pageW - $w) / 2, $y, $w, $h, 'png');
    }

    /**
     * یک خط متن، با مرکز (cx, cy). اندازهٔ فونت طوری انتخاب می‌شود که عرض متن
     * از $maxW و اندازه از $maxPt بیشتر نشود (متن هیچ‌وقت دو خطی نمی‌شود).
     */
    private function drawLine(
        Mpdf $mpdf,
        string $text,
        string $font,
        bool $rtl,
        float $cx,
        float $cy,
        float $maxW,
        float $maxPt,
    ): void {
        $mpdf->SetFont($font, 'B', 10);

        $shaped = $text;
        $otl = false;
        if ($rtl && ! empty($mpdf->CurrentFont['useOTL'])) {
            $engine = (new ReflectionProperty(Mpdf::class, 'otl'))->getValue($mpdf);
            $shaped = $engine->applyOTL($text, $mpdf->CurrentFont['useOTL']);
            $otl = $engine->OTLdata;
        }
        $widthAt10 = $mpdf->GetStringWidth($shaped, true, $otl);
        $pt = round(min($maxPt, 10 * $maxW / max($widthAt10, 0.1)), 2);

        $boxW = $maxW + 4;
        $boxH = $pt * 0.3528 * 1.6;
        $dir = $rtl ? 'rtl' : 'ltr';

        $safe = str_replace('  ', ' &nbsp;', e($text));

        $mpdf->WriteFixedPosHTML(
            "<div style=\"font-family:{$font};font-size:{$pt}pt;font-weight:bold;line-height:1.2;text-align:center;direction:{$dir};\">{$safe}</div>",
            $cx - $boxW / 2,
            $cy - $boxH / 2.6,
            $boxW,
            $boxH,
            'visible',
        );
    }
}