<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Support\Warehouse\ZplPersianTextRaster;

class CartonLabelZplGenerator
{
    public function __construct(
        private BarcodeLabelSettingsService $settings,
        private ZplPersianTextRaster $persianRaster,
    ) {}

    /**
     * @return array{width_dots: int, height_dots: int, dpi: int, width_mm: float, height_mm: float}
     */
    public function dimensions(): array
    {
        $dpi = max(150, (int) config('barbin.zpl.dpi', 203));
        $widthMm = max(20.0, (float) config('barbin.zpl.width_mm', 100));
        $heightMm = max(15.0, (float) config('barbin.zpl.height_mm', 60));

        return [
            'dpi' => $dpi,
            'width_mm' => $widthMm,
            'height_mm' => $heightMm,
            'width_dots' => $this->mmToDots($widthMm, $dpi),
            'height_dots' => $this->mmToDots($heightMm, $dpi),
        ];
    }

    /**
     * @return array{serial: string, product_code: string, description: ?string, half_role: CartonHalfRole, small_pieces: ?int, large_pieces: ?int, warehouse_name: string, receipt_number: ?string, received_at: string}
     */
    public function samplePayload(): array
    {
        return [
            'serial' => 'N5-PCS-261212-VR-BRB',
            'product_code' => '080302606526',
            'description' => 'پارس اوپال 28 پارچه 6 نفره طرح پرهام کد 526',
            'half_role' => CartonHalfRole::Single,
            'small_pieces' => 31,
            'large_pieces' => 79,
            'warehouse_name' => 'انبار مرکزی',
            'receipt_number' => 'IN-2026-0001',
            'received_at' => '1404/10/07 14:30',
        ];
    }

    public function renderSample(): string
    {
        return $this->render([$this->samplePayload()]);
    }

    /**
     * @param  list<array{serial: string, product_code: string, description: ?string, half_role: CartonHalfRole, small_pieces: ?int, large_pieces: ?int, warehouse_name: string, receipt_number: ?string, received_at: string}>  $labels
     */
    public function render(array $labels): string
    {
        $out = '';
        foreach ($labels as $label) {
            $out .= $this->renderOne($label);
        }

        return $out;
    }

    /**
     * Layout «user_v2» — بر پایهٔ ZPL تست شما (GK888t 100×60)، بدون هم‌پوشانی و یک برچسب = یک ^PQ1.
     *
     * @param  array{serial: string, product_code: string, description: ?string, half_role: CartonHalfRole, small_pieces: ?int, large_pieces: ?int, warehouse_name: string, receipt_number: ?string, received_at: string}  $label
     */
    private function renderOne(array $label): string
    {
        $cfg = $this->settings->get();
        $fields = $cfg['fields'];
        $dim = $this->dimensions();
        $w = $dim['width_dots'];
        $h = $dim['height_dots'];

        $marginX = 25;
        $innerW = $w - ($marginX * 2);

        $serial = $this->zplField((string) $label['serial']);
        $qualityLine = $this->zplField((string) config('barbin.zpl.quality_line', 'H.T  GRADE A'));
        $rawWarranty = (string) config('barbin.zpl.warranty_line_fa', 'برای فعال سازی گارانتی رمزینه را اسکن کنید');

        $darkness = max(0, min(30, (int) config('barbin.zpl.darkness', 15)));
        $barModule = max(1, min(10, (int) config('barbin.zpl.barcode_module', 3)));
        $barRatio = 2;
        $barcodeHeight = max(40, (int) config('barbin.zpl.barcode_height_dots', 100));
        $qrMag = max(1, min(10, (int) config('barbin.zpl.qr_mag', 8)));

        // نواحی عمودی (dot) — بارکد ~25–125، شرح ~132–200، QR چپ + متن راست ~205–395، گارانتی ~400–470
        $barcodeY = 25;
        $descY = 132;
        $qrX = 24;
        $qrY = 205;
        $metaX = 248;
        $metaW = $w - $metaX - $marginX;
        $serialY = 212;
        $gradeY = 298;
        $warrantyY = 400;

        $zpl = "^XA\n";
        $zpl .= "^PW{$w}\n";
        $zpl .= "^LL{$h}\n";
        $zpl .= "^LH0,0\n";
        $zpl .= "^PO0\n";
        $zpl .= "^MMT\n";
        $zpl .= "^MD{$darkness}\n";

        $zpl .= "^FO{$marginX},{$barcodeY}^BY{$barModule},{$barRatio},{$barcodeHeight}^BCN,{$barcodeHeight},N,N,N^FD{$serial}^FS\n";

        if (! empty($fields['show_description']) && filled($label['description'])) {
            $rawDescription = mb_strimwidth((string) $label['description'], 0, 96, '…', 'UTF-8');
            $descRaster = $this->persianRaster->raster($rawDescription, $innerW, 30, 'C', 2);
            if ($descRaster !== null) {
                $zpl .= $this->persianRaster->fieldCommand($marginX, $descY, $descRaster);
            }
        }

        $zpl .= "^FO{$qrX},{$qrY}^BQN,2,{$qrMag}^FDMA,{$serial}^FS\n";
        $zpl .= "^FO{$metaX},{$serialY}^A0N,32,30^FB{$metaW},2,0,L,0^FD{$serial}^FS\n";
        $zpl .= "^FO{$metaX},{$gradeY}^A0N,36,32^FB{$metaW},1,0,L,0^FD{$qualityLine}^FS\n";

        $warrantyRaster = $this->persianRaster->raster($rawWarranty, $innerW, 26, 'R', 2);
        if ($warrantyRaster !== null) {
            $zpl .= $this->persianRaster->fieldCommand($marginX, $warrantyY, $warrantyRaster);
        }

        // یک برچسب، خروج کامل (کمک به مشکل «نصف لیبل» با چاپ دوباره)
        $zpl .= "^PQ1,0,1,Y\n";
        $zpl .= "^XZ\n";

        return $zpl;
    }

    private function mmToDots(float $mm, int $dpi): int
    {
        return (int) round($mm / 25.4 * $dpi);
    }

    private function zplField(string $value): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);

        return str_replace(['\\', '^', '~'], ['\\\\', '\\^', '\\~'], $value);
    }
}