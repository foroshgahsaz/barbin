<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;

class CartonLabelZplGenerator
{
    public function __construct(
        private BarcodeLabelSettingsService $settings,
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
     * @param  array{serial: string, product_code: string, description: ?string, half_role: CartonHalfRole, small_pieces: ?int, large_pieces: ?int, warehouse_name: string, receipt_number: ?string, received_at: string}  $label
     */
    private function renderOne(array $label): string
    {
        $cfg = $this->settings->get();
        $fields = $cfg['fields'];
        $dim = $this->dimensions();
        $w = $dim['width_dots'];
        $h = $dim['height_dots'];
        $marginX = 24;
        $innerW = $w - ($marginX * 2);

        $serial = $this->zplField((string) $label['serial']);
        $qualityLine = $this->zplField((string) config('barbin.zpl.quality_line', 'H.T  GRADE A'));
        $warrantyLine = $this->zplField((string) config('barbin.zpl.warranty_line_fa', 'برای فعال سازی گارانتی رمزینه را اسکن کنید'));

        $description = '';
        if (! empty($fields['show_description']) && filled($label['description'])) {
            $description = $this->zplField(mb_strimwidth((string) $label['description'], 0, 88, '…'));
        }

        $zpl = "^XA\n";
        $zpl .= "^PW{$w}\n";
        $zpl .= "^LL{$h}\n";
        $zpl .= "^LH0,0\n";
        $zpl .= "^CI28\n";

        $zpl .= "^FO{$marginX},18^BY2,3,72^BCN,72,Y,N,N^FD{$serial}^FS\n";
        $zpl .= "^FO{$marginX},98^GB{$innerW},2,2^FS\n";

        if ($description !== '') {
            $zpl .= "^FO{$marginX},108^A0N,22,20^FB{$innerW},2,0,C,0^FD{$description}^FS\n";
        }

        $zpl .= "^FO{$marginX},168^GB{$innerW},2,2^FS\n";
        $zpl .= "^FO".($marginX + 8).",188^BQN,2,5^FDMA,{$serial}^FS\n";

        $textX = $marginX + 175;
        $textW = $w - $textX - $marginX;
        $zpl .= "^FO{$textX},196^A0N,24,22^FB{$textW},1,0,L,0^FD{$serial}^FS\n";

        if (! empty($fields['show_half_role'])) {
            $role = $label['half_role'];
            $pieces = $role === CartonHalfRole::Small ? $label['small_pieces'] : ($role === CartonHalfRole::Large ? $label['large_pieces'] : null);
            $roleLine = $this->zplField($this->roleAscii($role, $pieces));
            $zpl .= "^FO{$textX},228^A0N,18,18^FB{$textW},1,0,L,0^FD{$roleLine}^FS\n";
        }

        $zpl .= "^FO{$textX},252^A0N,20,18^FB{$textW},1,0,L,0^FD{$qualityLine}^FS\n";
        $zpl .= "^FO{$textX},280^A0N,18,16^FB{$textW},2,0,R,0^FD{$warrantyLine}^FS\n";

        $zpl .= "^XZ\n";

        return $zpl;
    }

    private function mmToDots(float $mm, int $dpi): int
    {
        return (int) round($mm / 25.4 * $dpi);
    }

    private function roleAscii(CartonHalfRole $role, ?int $pieces): string
    {
        return match ($role) {
            CartonHalfRole::Single => 'SINGLE CARTON',
            CartonHalfRole::Small => $pieces !== null ? "SMALL SET {$pieces}pc" : 'SMALL SET',
            CartonHalfRole::Large => $pieces !== null ? "LARGE SET {$pieces}pc" : 'LARGE SET',
        };
    }

    private function zplField(string $value): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);

        return str_replace(['\\', '^', '~'], ['\\\\', '\\^', '\\~'], $value);
    }
}