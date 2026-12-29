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
     * Layout «sample_v1» — مطابق نمونه PDF (100×60 mm): بارکد بالا، شرح، QR چپ + سریال/GRADE راست، گارانتی پایین.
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

        $marginX = 20;
        $innerW = $w - ($marginX * 2);

        $serial = $this->zplField((string) $label['serial']);
        $qualityLine = $this->zplField((string) config('barbin.zpl.quality_line', 'H.T  GRADE A'));
        $warrantyLine = $this->zplField((string) config('barbin.zpl.warranty_line_fa', 'برای فعال سازی گارانتی رمزینه را اسکن کنید'));

        $description = '';
        if (! empty($fields['show_description']) && filled($label['description'])) {
            $description = $this->zplField(mb_strimwidth((string) $label['description'], 0, 96, '…'));
        }

        $darkness = max(0, min(30, (int) config('barbin.zpl.darkness', 25)));
        $barModule = max(1, min(10, (int) config('barbin.zpl.barcode_module', 3)));
        $barRatio = 2;
        $barcodeHeight = max(40, (int) config('barbin.zpl.barcode_height_dots', 100));
        $qrMag = max(1, min(10, (int) config('barbin.zpl.qr_mag', 8)));

        $barcodeY = 14;
        $line1Y = 104;
        $descY = 112;
        $line2Y = 168;
        $qrX = 28;
        $qrY = 178;
        $metaX = 208;
        $metaW = $w - $metaX - $marginX;
        $serialY = 184;
        $gradeY = 224;
        $warrantyY = (int) round($h - 52);

        $zpl = "^XA\n";
        $zpl .= "^PW{$w}\n";
        $zpl .= "^LL{$h}\n";
        $zpl .= "^LH0,0\n";
        $zpl .= "^PO0\n";
        $zpl .= "^MMT\n";
        $zpl .= "^MD{$darkness}\n";

        $zpl .= "^FO{$marginX},{$barcodeY}^BY{$barModule},{$barRatio},{$barcodeHeight}^BCN,{$barcodeHeight},N,N,N^FD{$serial}^FS\n";
        $zpl .= $this->dashedHorizontalRule($marginX, $line1Y, $innerW);

        if ($description !== '') {
            $rawDescription = mb_strimwidth((string) $label['description'], 0, 96, '…', 'UTF-8');
            $descRaster = $this->persianRaster->raster($rawDescription, $innerW, 22, 'C', 2);
            if ($descRaster !== null) {
                $zpl .= $this->persianRaster->fieldCommand($marginX, $descY, $descRaster);
            } else {
                $zpl .= "^FO{$marginX},{$descY}^A0N,26,22^FB{$innerW},2,6,C,0^FD{$description}^FS\n";
            }
        }

        $zpl .= $this->dashedHorizontalRule($marginX, $line2Y, $innerW);
        $zpl .= "^FO{$qrX},{$qrY}^BQN,2,{$qrMag}^FDMA,{$serial}^FS\n";
        $zpl .= "^FO{$metaX},{$serialY}^A0N,28,24^FB{$metaW},2,0,L,0^FD{$serial}^FS\n";
        $zpl .= "^FO{$metaX},{$gradeY}^A0N,22,20^FB{$metaW},1,0,L,0^FD{$qualityLine}^FS\n";

        $rawWarranty = (string) config('barbin.zpl.warranty_line_fa', 'برای فعال سازی گارانتی رمزینه را اسکن کنید');
        $warrantyRaster = $this->persianRaster->raster($rawWarranty, $innerW, 18, 'R', 2);
        if ($warrantyRaster !== null) {
            $warrantyYRaster = max($qrY, $warrantyY - 8);
            $zpl .= $this->persianRaster->fieldCommand($marginX, $warrantyYRaster, $warrantyRaster);
        } else {
            $zpl .= "^FO{$marginX},{$warrantyY}^A0N,20,18^FB{$innerW},2,4,R,0^FD{$warrantyLine}^FS\n";
        }

        $zpl .= "^XZ\n";

        return $zpl;
    }

    private function dashedHorizontalRule(int $x, int $y, int $width): string
    {
        $dash = 8;
        $gap = 6;
        $out = '';
        $pos = 0;
        while ($pos < $width) {
            $seg = min($dash, $width - $pos);
            $out .= "^FO".($x + $pos).",{$y}^GB{$seg},1,1^FS\n";
            $pos += $seg + $gap;
        }

        return $out;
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