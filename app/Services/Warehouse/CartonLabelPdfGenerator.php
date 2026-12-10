<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Models\CatalogProduct;
use App\Support\MpdfTempDir;
use App\Support\WarehouseLabelStorage;
use Mpdf\Mpdf;
use Picqer\Barcode\BarcodeGeneratorPNG;

class CartonLabelPdfGenerator
{
    public function __construct(
        private BarcodeLabelSettingsService $settings,
    ) {}

    /**
     * @param  list<array{serial: string, product_code: string, description: ?string, half_role: CartonHalfRole, small_pieces: ?int, large_pieces: ?int, warehouse_name: string, receipt_number: ?string, received_at: string}>  $labels
     */
    public function generateToStoragePath(array $labels, string $relativePath): string
    {
        $binary = $this->renderPdfBinary($labels);
        $token = WarehouseLabelStorage::put($relativePath, $binary);
        $absolute = WarehouseLabelStorage::absolute($token);

        return $absolute ?? throw new \RuntimeException('ذخیره PDF لیبل ناموفق بود.');
    }

    /**
     * @param  list<array<string, mixed>>  $labels
     */
    public function renderPdfBinary(array $labels): string
    {
        $cfg = $this->settings->get();
        $fields = $cfg['fields'];
        $cols = $cfg['cols'];
        $rows = $cfg['rows'];
        $perPage = $cols * $rows;

        $generator = new BarcodeGeneratorPNG;
        $html = '<html><head><meta charset="utf-8"><style>
            body { font-family: sans-serif; direction: rtl; }
            table.grid { width: 100%; border-collapse: collapse; }
            td.cell { border: 1px dashed #999; padding: 6px; vertical-align: top; height: 110px; font-size: 10px; }
            .role { color: #b45309; font-weight: bold; font-size: 11px; }
            .code { font-family: monospace; direction: ltr; font-size: 9px; }
            img.bc { width: 100%; max-height: 38px; }
        </style></head><body>';

        $chunks = array_chunk($labels, $perPage);
        foreach ($chunks as $pageIndex => $pageLabels) {
            if ($pageIndex > 0) {
                $html .= '<pagebreak />';
            }
            $html .= '<table class="grid">';
            $i = 0;
            for ($r = 0; $r < $rows; $r++) {
                $html .= '<tr>';
                for ($c = 0; $c < $cols; $c++) {
                    $label = $pageLabels[$i] ?? null;
                    $i++;
                    $html .= '<td class="cell">';
                    if ($label !== null) {
                        $html .= $this->cellHtml($label, $fields, $generator);
                    }
                    $html .= '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</table>';
        }

        $html .= '</body></html>';

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 8,
            'margin_bottom' => 8,
            'tempDir' => MpdfTempDir::path(),
        ]);
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    /**
     * @param  array<string, bool>  $fields
     */
    private function cellHtml(array $label, array $fields, BarcodeGeneratorPNG $generator): string
    {
        $role = $label['half_role'];
        $pieces = $role === CartonHalfRole::Small ? $label['small_pieces'] : ($role === CartonHalfRole::Large ? $label['large_pieces'] : null);
        $roleText = $role->labelFa($pieces);

        $png = base64_encode($generator->getBarcode($label['serial'], $generator::TYPE_CODE_128));
        $out = '<img class="bc" src="data:image/png;base64,'.$png.'" alt="" />';

        if (! empty($fields['show_half_role'])) {
            $out .= '<div class="role">'.e($roleText).'</div>';
        }
        if (! empty($fields['show_description']) && filled($label['description'])) {
            $out .= '<div>'.e(mb_strimwidth((string) $label['description'], 0, 80, '…')).'</div>';
        }
        if (! empty($fields['show_product_code'])) {
            $out .= '<div class="code">'.e($label['product_code']).'</div>';
        }
        if (! empty($fields['show_warehouse'])) {
            $out .= '<div>'.e($label['warehouse_name']).'</div>';
        }
        if (! empty($fields['show_received_at'])) {
            $out .= '<div>'.e($label['received_at']).'</div>';
        }
        if (! empty($fields['show_receipt_number']) && filled($label['receipt_number'])) {
            $out .= '<div>حواله: '.e((string) $label['receipt_number']).'</div>';
        }
        if (! empty($fields['show_serial'])) {
            $out .= '<div class="code">'.e($label['serial']).'</div>';
        }

        return $out;
    }

    public function descriptionForCode(string $productCode, ?string $fallback = null): ?string
    {
        $fromCatalog = CatalogProduct::query()->where('product_code', $productCode)->value('description');

        return $fromCatalog ?? $fallback;
    }
}