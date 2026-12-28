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
        $heightMm = max(15.0, (float) config('barbin.zpl.height_mm', 50));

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
            'serial' => 'SAMPLE-GK888T-001',
            'product_code' => '100234',
            'description' => 'نمونه شرح کالا — در ZPL فعلاً لاتین/اعداد',
            'half_role' => CartonHalfRole::Small,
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

        $serial = $this->zplField((string) $label['serial']);
        $role = $label['half_role'];
        $pieces = $role === CartonHalfRole::Small ? $label['small_pieces'] : ($role === CartonHalfRole::Large ? $label['large_pieces'] : null);

        $lines = [];
        if (! empty($fields['show_half_role'])) {
            $lines[] = $this->roleAscii($role, $pieces);
        }
        if (! empty($fields['show_product_code'])) {
            $lines[] = 'CODE: '.$this->asciiOnly((string) $label['product_code']);
        }
        if (! empty($fields['show_description']) && filled($label['description'])) {
            $lines[] = $this->asciiOnly(mb_strimwidth((string) $label['description'], 0, 42, '...'));
        }
        if (! empty($fields['show_warehouse'])) {
            $lines[] = 'WH: '.$this->asciiOnly((string) $label['warehouse_name']);
        }
        if (! empty($fields['show_received_at'])) {
            $lines[] = 'RCV: '.$this->asciiOnly((string) $label['received_at']);
        }
        if (! empty($fields['show_receipt_number']) && filled($label['receipt_number'])) {
            $lines[] = 'RCP: '.$this->asciiOnly((string) $label['receipt_number']);
        }

        $barcodeY = 28;
        $barcodeHeight = 56;
        $barcodeX = 24;
        $qrX = max(24, $w - 160);
        $qrY = 24;
        $textY = $barcodeY + $barcodeHeight + 18;
        $textX = 24;
        $lineHeight = 26;

        $zpl = "^XA\n";
        $zpl .= "^PW{$w}\n";
        $zpl .= "^LL{$h}\n";
        $zpl .= "^LH0,0\n";
        $zpl .= "^CI28\n";
        $zpl .= "^FO{$barcodeX},{$barcodeY}^BY2,2,{$barcodeHeight}^BCN,{$barcodeHeight},Y,N,N^FD{$serial}^FS\n";
        $zpl .= "^FO{$qrX},{$qrY}^BQN,2,4^FDMA,{$serial}^FS\n";

        if (! empty($fields['show_serial'])) {
            $serialY = $textY + count($lines) * $lineHeight + 4;
            $zpl .= "^FO{$textX},{$serialY}^A0N,22,22^FD{$serial}^FS\n";
        }

        foreach ($lines as $i => $line) {
            $y = $textY + ($i * $lineHeight);
            $zpl .= '^FO'.$textX.','.$y.'^A0N,22,22^FD'.$this->zplField($line).'^FS'."\n";
        }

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
            CartonHalfRole::Single => 'TYPE: SINGLE CARTON',
            CartonHalfRole::Small => $pieces !== null ? "TYPE: SMALL SET ({$pieces}pc)" : 'TYPE: SMALL SET',
            CartonHalfRole::Large => $pieces !== null ? "TYPE: LARGE SET ({$pieces}pc)" : 'TYPE: LARGE SET',
        };
    }

    private function asciiOnly(string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        if ($value === '') {
            return '-';
        }

        $latin = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($latin !== false && trim($latin) !== '') {
            return trim($latin);
        }

        return preg_replace('/[^\x20-\x7E]/', '', $value) ?: '-';
    }

    private function zplField(string $value): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);

        return str_replace(['\\', '^', '~'], ['\\\\', '\\^', '\\~'], $value);
    }
}