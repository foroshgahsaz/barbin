<?php

namespace App\Services\Pdf;

use App\Models\SalesFile;
use App\Models\SystemSetting;
use App\Services\Sales\SalesCustomerOutputOptions;
use App\Services\Sales\SalesFileInventorySyncService;
use App\Support\ProductCode;
use App\Support\MediaPath;
use App\Support\MpdfTempDir;
use App\Support\PdfBrandingLogos;
use App\Support\PdfImageEmbed;
use App\Support\ProductImageLookup;
use App\Services\Inventory\InventoryOutputSettings;
use App\Support\SalesOutputFilter;
use App\Support\SalesPdfCardGrouper;
use App\Support\StoragePaths;
use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class SalesPdfGenerator
{
    private const PDF_STYLES = <<<'CSS'
body { font-family: dejavusans, sans-serif; font-size: 10pt; color: #1a1a1a; margin: 0; padding: 0; }
CSS;

    public function generate(SalesFile $salesFile, ?SalesCustomerOutputOptions $options = null): string
    {
        $options ??= SalesCustomerOutputOptions::fromSalesFile($salesFile);
        $relativePath = $this->renderToStorage($salesFile, uniqid('list_', true).'.pdf', $options);

        $options->applyToSalesFile($salesFile);
        $salesFile->update([
            'pdf_path' => $relativePath,
            'pdf_generated_at' => now(),
            'meta' => $salesFile->meta,
        ]);

        return $relativePath;
    }

    public function generateMessengerCopy(SalesFile $salesFile, ?SalesCustomerOutputOptions $options = null): string
    {
        $options ??= SalesCustomerOutputOptions::fromSalesFile($salesFile);

        return $this->renderToStorage($salesFile, uniqid('messenger_', true).'.pdf', $options);
    }

    private function renderToStorage(SalesFile $salesFile, string $filename, SalesCustomerOutputOptions $options): string
    {
        $salesFile->loadMissing(['items', 'owner']);

        if ($options->showStock || InventoryOutputSettings::requiresInventorySyncForChannel(SalesOutputFilter::CHANNEL_PDF)) {
            app(SalesFileInventorySyncService::class)->sync($salesFile);
            $salesFile->load('items');
        }

        $resolved = SalesOutputFilter::resolveForOutput($salesFile->items, SalesOutputFilter::CHANNEL_PDF);
        $items = $resolved['items'];
        if ($items === []) {
            throw new \RuntimeException(
                'هیچ ردیفی برای PDF باقی نماند (فیلتر موجودی یا نبود تصویر). حداقل موجودی را در تنظیمات › موجودی بررسی کنید.',
            );
        }

        @ini_set('pcre.backtrack_limit', (string) max(1_000_000, (int) ini_get('pcre.backtrack_limit')));

        $branding = $this->branding();
        $imageMap = ProductImageLookup::mapForSalesItems($items);
        if ($options->excludeWithoutImages) {
            $items = $this->itemsWithReadableImage($items, $imageMap);
            if ($items === []) {
                throw new \RuntimeException('هیچ محصولی با تصویر برای کاتالوگ PDF پیدا نشد.');
            }
        }

        $cards = SalesPdfCardGrouper::group($items, $imageMap, $options->showStock, $options->showPrice);
        if ($options->excludeWithoutImages) {
            $cards = $this->cardsWithReadableImage($cards);
        }
        if ($cards === []) {
            throw new \RuntimeException('هیچ کارت کاتالوگ با تصویر برای PDF ساخته نشد.');
        }

        $imgW = PdfImageEmbed::catalogDisplayWidthPx();
        $imgH = PdfImageEmbed::catalogDisplayHeightPx();
        $showStock = $options->showStock;
        $showPrice = $options->showPrice;
        $cards = $this->withCatalogImageLayout($cards, $imgW, $imgH);
        $cardRows = array_chunk($cards, 2);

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

        $mpdf->simpleTables = true;
        $mpdf->packTableData = true;

        $mpdf->SetHTMLFooter($this->footerHtml($branding));

        $mpdf->WriteHTML(self::PDF_STYLES, HTMLParserMode::HEADER_CSS);
        $mpdf->WriteHTML(
            view('pdf.sales-cover', compact('branding'))->render(),
            HTMLParserMode::HTML_BODY,
        );

        $mpdf->WriteHTML('<table width="100%" cellpadding="4" cellspacing="0">', HTMLParserMode::HTML_BODY);

        foreach ($cardRows as $pair) {
            $mpdf->WriteHTML(
                view('pdf.sales-card-row', compact('pair', 'imgW', 'imgH', 'showStock', 'showPrice'))->render(),
                HTMLParserMode::HTML_BODY,
            );
        }

        $mpdf->WriteHTML('</table>', HTMLParserMode::HTML_BODY);

        $relativePath = 'sales-pdfs/'.$salesFile->id.'/'.$filename;
        StoragePaths::ensureDirectory('sales-pdfs/'.$salesFile->id);

        $pdfBinary = $mpdf->Output('', Destination::STRING_RETURN);
        StoragePaths::putGeneratedFile($relativePath, $pdfBinary);

        return $relativePath;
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
            'partner_logos_absolute' => PdfBrandingLogos::partnerAbsolutesForMpdf(),
            'partner_logos_per_row' => max(3, min(6, (int) config('barbin.pdf.partner_logos_per_row', 4))),
            'cover_main_logo_width' => (int) config('barbin.pdf.cover_main_logo_width', 280),
            'cover_partner_logo_width' => (int) config('barbin.pdf.cover_partner_logo_width', 104),
            'cover_content_height_mm' => (int) config('barbin.pdf.cover_content_height_mm', 265),
        ];
    }

    private function footerHtml(array $branding): string
    {
        $name = e($branding['company_name']);
        $phone = e($branding['phone']);
        $site = e($branding['website']);

        return "<div style='text-align:center;font-size:9px;'>{$name} | {$phone} | {$site}</div>";
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return list<array<string, mixed>>
     */
    private function withCatalogImageLayout(array $cards, int $imgW, int $imgH): array
    {
        foreach ($cards as &$card) {
            $path = $card['image_path'] ?? null;
            if (! filled($path) || ! is_readable((string) $path)) {
                continue;
            }
            $card['image_layout'] = PdfImageEmbed::layoutForSalesCard((string) $path, $imgW, $imgH);
        }
        unset($card);

        return $cards;
    }

    /**
     * @param  list<\App\Models\SalesFileItem>  $items
     * @param  array<string, string>  $imageMap
     * @return list<\App\Models\SalesFileItem>
     */
    private function itemsWithReadableImage(array $items, array $imageMap): array
    {
        $out = [];
        foreach ($items as $item) {
            $codeKey = ProductCode::normalize($item->product_code) ?? $item->product_code;
            $path = $imageMap[$codeKey] ?? null;
            if (filled($path) && is_readable((string) $path)) {
                $out[] = $item;
            }
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return list<array<string, mixed>>
     */
    private function cardsWithReadableImage(array $cards): array
    {
        return array_values(array_filter(
            $cards,
            fn (array $card) => filled($card['image_path'] ?? null) && is_readable((string) $card['image_path']),
        ));
    }

}
