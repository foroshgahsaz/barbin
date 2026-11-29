<?php

namespace App\Services\Pdf;

use App\Models\SalesFile;
use App\Models\SystemSetting;
use App\Models\SalesFileItem;
use App\Support\JalaliDate;
use App\Support\MediaPath;
use App\Support\PdfImageEmbed;
use App\Support\MpdfTempDir;
use App\Support\ProductCode;
use App\Support\ProductImageLookup;
use App\Support\SalesOutputFilter;
use App\Support\StoragePaths;
use App\Support\StockDisplay;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class SalesPdfGenerator
{
    public function generate(SalesFile $salesFile): string
    {
        $salesFile->loadMissing(['items', 'owner']);

        $branding = $this->branding();
        $items = SalesOutputFilter::filterItems($salesFile->items);
        $imageMap = ProductImageLookup::mapForSalesItems($items);

        $html = view('pdf.sales-list', [
            'salesFile' => $salesFile,
            'branding' => $branding,
            'cardRows' => $this->buildCardRows($items, $imageMap),
            'imgW' => PdfImageEmbed::catalogDisplayWidthPx(),
            'imgH' => PdfImageEmbed::catalogDisplayHeightPx(),
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavusans',
            'directionality' => 'rtl',
            'autoLangToFont' => true,
            'autoScriptToLang' => true,
            'tempDir' => MpdfTempDir::path(),
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 16,
        ]);

        $mpdf->SetHTMLFooter($this->footerHtml($branding));
        $mpdf->WriteHTML($html);

        $relativePath = 'sales-pdfs/'.$salesFile->id.'/'.uniqid('list_', true).'.pdf';
        StoragePaths::ensureDirectory('sales-pdfs/'.$salesFile->id);

        $pdfBinary = $mpdf->Output('', Destination::STRING_RETURN);
        StoragePaths::putGeneratedFile($relativePath, $pdfBinary);

        $salesFile->update([
            'pdf_path' => $relativePath,
            'pdf_generated_at' => now(),
        ]);

        return $relativePath;
    }

    /**
     * @param  list<SalesFileItem>  $items
     * @param  array<string, string>  $imageMap
     * @return list<list<array{image_src: ?string, title: string, stock: string, price: string}>>
     */
    private function buildCardRows(array $items, array $imageMap): array
    {
        $cards = [];
        foreach ($items as $item) {
            $codeKey = ProductCode::normalize($item->product_code) ?? $item->product_code;
            $stock = StockDisplay::quantityForDisplay(
                $item->stock_quantity !== null ? (float) $item->stock_quantity : null,
                $item->stock_status,
            );
            $price = $item->price !== null
                ? JalaliDate::toPersianDigits(number_format((float) $item->price, 0))
                : '—';

            $absolute = $imageMap[$codeKey] ?? null;

            $cards[] = [
                'image_src' => PdfImageEmbed::dataUriFromAbsolute($absolute),
                'title' => $item->description ?: $item->product_code,
                'stock' => JalaliDate::toPersianDigits($stock),
                'price' => $price,
            ];
        }

        return array_chunk($cards, 2);
    }

    private function branding(): array
    {
        $logoPath = SystemSetting::getValue('branding', 'logo_path');
        $logoAbsolute = null;
        if (filled($logoPath)) {
            $path = is_array($logoPath) ? ($logoPath[0] ?? null) : $logoPath;
            if (filled($path)) {
                $absolute = MediaPath::absolute((string) $path);
                $logoAbsolute = $absolute !== null ? PdfImageEmbed::logoForMpdf($absolute) : null;
            }
        }

        return [
            'company_name' => SystemSetting::getValue('branding', 'company_name', config('app.name')),
            'phone' => SystemSetting::getValue('branding', 'phone', ''),
            'website' => SystemSetting::getValue('branding', 'website', ''),
            'address' => SystemSetting::getValue('branding', 'address', ''),
            'logo_path' => $logoPath,
            'logo_absolute' => $logoAbsolute,
            'logo_data_uri' => PdfImageEmbed::dataUriFromAbsolute($logoAbsolute),
        ];
    }

    private function footerHtml(array $branding): string
    {
        $name = e($branding['company_name']);
        $phone = e($branding['phone']);
        $site = e($branding['website']);

        return "<div style='text-align:center;font-size:9px;'>{$name} | {$phone} | {$site}</div>";
    }

    public function formatStockCell(\App\Models\SalesFileItem $item): string
    {
        return StockDisplay::quantityForDisplay(
            $item->stock_quantity !== null ? (float) $item->stock_quantity : null,
            $item->stock_status,
        );
    }
}