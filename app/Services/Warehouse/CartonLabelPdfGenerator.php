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
        $perPage = max(1, $cols * $rows);

        $generator = new BarcodeGeneratorPNG;

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 8,
            'margin_bottom' => 8,
            'tempDir' => MpdfTempDir::path(),
        ]);

        $mpdf->WriteHTML($this->documentStylesHtml());

        $pageChunks = array_chunk($labels, $perPage);

        foreach ($pageChunks as $pageIndex => $pageLabels) {
            $mpdf->WriteHTML($this->pageGridHtml($pageLabels, $cols, $rows, $fields, $generator, $pageIndex > 0));
        }

        $mpdf->WriteHTML('</body></html>');

        return $mpdf->Output('', 'S');
    }

    private function documentStylesHtml(): string
    {
        return '<html><head><meta charset="utf-8"><style>
            body { font-family: sans-serif; direction: rtl; }
            table.grid { width: 100%; border-collapse: collapse; }
            td.cell { border: 1px dashed #bbb; padding: 10px 8px; vertical-align: top; height: 250px; font-size: 12px; line-height: 1.45; text-align: center; }
            .label-body { text-align: center; width: 100%; }
            .role { color: #b45309; font-weight: bold; font-size: 14px; margin-top: 6px; text-align: center; }
            .desc { font-size: 12px; font-weight: 600; margin-top: 4px; text-align: center; }
            .code { font-family: DejaVu Sans Mono, monospace; direction: ltr; font-size: 11px; margin-top: 3px; text-align: center; }
            .meta { font-size: 11px; color: #333; margin-top: 2px; text-align: center; }
            table.scan-codes { margin: 0 auto 8px auto; border-collapse: collapse; }
            table.scan-codes td { vertical-align: middle; text-align: center; padding: 2px 4px; }
            img.bc { display: inline-block; width: 100%; max-width: 168px; max-height: 44px; min-height: 32px; }
        </style></head><body>';
    }

    /**
     * @param  list<array<string, mixed>>  $pageLabels
     * @param  array<string, bool>  $fields
     */
    private function pageGridHtml(
        array $pageLabels,
        int $cols,
        int $rows,
        array $fields,
        BarcodeGeneratorPNG $generator,
        bool $pageBreakBefore,
    ): string {
        $html = $pageBreakBefore ? '<pagebreak />' : '';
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

        return $html;
    }

    /**
     * @param  array<string, bool>  $fields
     */
    private function cellHtml(array $label, array $fields, BarcodeGeneratorPNG $generator): string
    {
        $role = $label['half_role'];
        $pieces = $role === CartonHalfRole::Small ? $label['small_pieces'] : ($role === CartonHalfRole::Large ? $label['large_pieces'] : null);
        $roleText = $role->labelFa($pieces);

        $serial = (string) $label['serial'];
        $png = base64_encode($generator->getBarcode($serial, $generator::TYPE_CODE_128, 1.35, 44));
        $out = '<table class="scan-codes" align="center"><tr>';
        $out .= '<td><img class="bc" src="data:image/png;base64,'.$png.'" alt="" /></td>';
        $out .= '<td><barcode code="'.e($serial).'" type="QR" size="0.72" error="M" disableborder="1" /></td>';
        $out .= '</tr></table><div class="label-body">';

        if (! empty($fields['show_half_role'])) {
            $out .= '<div class="role">'.e($roleText).'</div>';
        }
        if (! empty($fields['show_description']) && filled($label['description'])) {
            $out .= '<div class="desc">'.e(mb_strimwidth((string) $label['description'], 0, 72, '…')).'</div>';
        }
        if (! empty($fields['show_product_code'])) {
            $out .= '<div class="code meta">'.e($label['product_code']).'</div>';
        }
        if (! empty($fields['show_warehouse'])) {
            $out .= '<div class="meta">'.e($label['warehouse_name']).'</div>';
        }
        if (! empty($fields['show_received_at'])) {
            $out .= '<div class="meta">'.e($label['received_at']).'</div>';
        }
        if (! empty($fields['show_receipt_number']) && filled($label['receipt_number'])) {
            $out .= '<div class="meta">حواله: '.e((string) $label['receipt_number']).'</div>';
        }
        if (! empty($fields['show_serial'])) {
            $out .= '<div class="code">'.e($label['serial']).'</div>';
        }

        $out .= '</div>';

        return $out;
    }

    public function descriptionForCode(string $productCode, ?string $fallback = null): ?string
    {
        $fromCatalog = CatalogProduct::query()->where('product_code', $productCode)->value('description');

        return $fromCatalog ?? $fallback;
    }
}