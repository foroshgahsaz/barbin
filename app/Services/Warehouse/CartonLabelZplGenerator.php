<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Enums\WarehousePackingType;
use App\Support\Warehouse\LabelPrintConfig;
use App\Support\Warehouse\ZplPersianTextRaster;

class CartonLabelZplGenerator
{
    /** ارتفاع طراحی اولیه لیبل (۶۰mm @ 203 dpi) — مقیاس عمودی از همین مبنا محاسبه می‌شود. */
    private const DESIGN_HEIGHT_DOTS = 480;
    public function __construct(
        private BarcodeLabelSettingsService $settings,
        private ZplPersianTextRaster $persianRaster,
    ) {}

    /**
     * @return array{width_dots: int, height_dots: int, dpi: int, width_mm: float, height_mm: float}
     */
    public function dimensions(): array
    {
        $dpi = max(150, LabelPrintConfig::int('dpi', 203));
        $widthMm = max(20.0, LabelPrintConfig::float('width_mm', 100));
        $heightMm = max(15.0, LabelPrintConfig::float('height_mm', 50));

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
            'serial' => 'BRB-VR-041028-IN0088-JLIL-N',
            'product_code' => '080302606526',
            'description' => 'پارس اوپال 28 پارچه 6 نفره طرح پرهام کد 526',
            'half_role' => CartonHalfRole::Large,
            'packing_type' => WarehousePackingType::TwoCarton,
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
     * Layout «final_7129» — مطابق label_final.zpl تأییدشده در انبار.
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
        $dpi = $dim['dpi'];

        $ml = $this->mmToDots(max(0, LabelPrintConfig::float('margin_left_mm', 0)), $dpi);
        $mr = $this->mmToDots(max(0, LabelPrintConfig::float('margin_right_mm', 0)), $dpi);
        $mt = $this->mmToDots(max(0, LabelPrintConfig::float('margin_top_mm', 0)), $dpi);
        $mb = $this->mmToDots(max(0, LabelPrintConfig::float('margin_bottom_mm', 0)), $dpi);
        $innerW = max(40, $w - $ml - $mr);
        $innerH = max(40, $h - $mt - $mb);

        $serial = $this->zplField((string) $label['serial']);
        $qualityBase = LabelPrintConfig::string('quality_line', 'H.T - GRADE A');
        $qualityLine = $this->zplField($qualityBase);
        $cartonMark = $this->cartonMark($label, $fields);
        $rawWarranty = LabelPrintConfig::string('warranty_line_fa', 'برای فعال سازی خدمات پس از فروش رمزینه را اسکن کنید');

        $darkness = LabelPrintConfig::int('darkness', 0);
        $heightScale = max(0.75, min(1.25, $innerH / self::DESIGN_HEIGHT_DOTS));
        $barcodeHeight = max(50, (int) round(max(60, LabelPrintConfig::int('barcode_height_dots', 150)) * $heightScale));
        $barModule = max(1, min(10, LabelPrintConfig::int('barcode_module', 3)));
        $qrMag = max(1, min(10, LabelPrintConfig::int('qr_mag', 7)));
        $usePq = LabelPrintConfig::bool('print_quantity_one', true);
        $descriptionFont = max(18, min(48, LabelPrintConfig::int('description_font_size', 32)));
        $warrantyFont = max(16, min(40, LabelPrintConfig::int('warranty_font_size', 28)));

        $yBarcode = $mt + $this->scaleY(15, $innerH);
        $ySerial = $mt + $this->scaleY(173, $innerH);
        $yDescription = $mt + $this->scaleY(212, $innerH);
        $yQr = $mt + $this->scaleY(270, $innerH);
        $yQuality = $mt + $this->scaleY(295, $innerH);
        $yWarranty = $mt + $this->scaleY(370, $innerH);

        $zpl = "^XA\n";
        $zpl .= "^PW{$w}\n";
        $zpl .= "^LL{$h}\n";
        $zpl .= "^LH0,0\n";
        $zpl .= "^CI28\n";
        if ($darkness > 0) {
            $zpl .= '^MD'.max(0, min(30, $darkness))."\n";
        }

        $xBarcode = $ml + 33;
        $zpl .= "^FO{$xBarcode},{$yBarcode}^BY{$barModule},2,{$barcodeHeight}^BCN,{$barcodeHeight},N,N,N,A^FD{$serial}^FS\n";
        $zpl .= "^FO{$ml},{$ySerial}^A0N,34,34^FB{$innerW},1,0,C^FD{$serial}\\&^FS\n";

        $rawDescription = '';
        if (! empty($fields['show_description']) && filled($label['description'])) {
            $rawDescription = mb_strimwidth((string) $label['description'], 0, 96, '…', 'UTF-8');
        }
        if ($rawDescription !== '') {
            $descRaster = $this->persianRaster->raster($rawDescription, 760, $descriptionFont, 'C', 2, 95, true);
            if ($descRaster !== null) {
                $zpl .= $this->persianRaster->fieldCommand($ml + 20, $yDescription, $descRaster);
            }
        }

        $zpl .= "^BY2,2,10\n";
        $zpl .= "^FO".($ml + 27).",{$yQr}^BQN,2,{$qrMag}^FDMA,{$serial}^FS\n";
        $qualityX = $ml + 220;
        $zpl .= "^FO{$qualityX},{$yQuality}^A0N,45,45^FD{$qualityLine}^FS\n";
        if ($cartonMark !== null) {
            $suffix = ' - '.$cartonMark;
            $suffixRaster = $this->persianRaster->raster($suffix, 360, 34, 'L', 2, 95, true);
            if ($suffixRaster !== null) {
                $suffixX = $qualityX + (int) (mb_strlen($qualityBase) * 24);
                $zpl .= $this->persianRaster->fieldCommand($suffixX, $yQuality + 6, $suffixRaster);
            }
        }

        $warrantyRaster = $this->persianRaster->raster($rawWarranty, 560, $warrantyFont, 'R', 2, 70, true);
        if ($warrantyRaster !== null) {
            $zpl .= $this->persianRaster->fieldCommand($ml + 216, $yWarranty, $warrantyRaster);
        }

        if ($usePq) {
            $zpl .= "^PQ1,0,1,Y\n";
        }

        $zpl .= "^XZ\n";

        return $zpl;
    }

    /**
     * @param  array{half_role?: CartonHalfRole|string|null}  $label
     * @param  array<string, mixed>  $fields
     */
    private function cartonMark(array $label, array $fields): ?string
    {
        if (empty($fields['show_half_role'])) {
            return null;
        }

        if ($this->packingType($label) === WarehousePackingType::Single) {
            return null;
        }

        $role = $label['half_role'] ?? null;
        if (! $role instanceof CartonHalfRole) {
            $role = is_string($role) ? CartonHalfRole::tryFrom($role) : null;
        }

        if ($role === null || $role === CartonHalfRole::Single) {
            return null;
        }

        return $role->zplCartonMarkFa();
    }

    /**
     * @param  array{packing_type?: WarehousePackingType|string|null}  $label
     */
    private function packingType(array $label): ?WarehousePackingType
    {
        $type = $label['packing_type'] ?? null;
        if ($type instanceof WarehousePackingType) {
            return $type;
        }

        return is_string($type) ? WarehousePackingType::tryFrom($type) : null;
    }

    private function mmToDots(float $mm, int $dpi): int
    {
        return (int) round($mm / 25.4 * $dpi);
    }

    private function scaleY(int $yAtDesignHeight, int $labelHeightDots): int
    {
        return max(0, (int) round($yAtDesignHeight * $labelHeightDots / self::DESIGN_HEIGHT_DOTS));
    }

    private function zplField(string $value): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);

        return str_replace(['\\', '^', '~'], ['\\\\', '\\^', '\\~'], $value);
    }
}
