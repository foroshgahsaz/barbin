<?php

namespace App\Services\Sales;

use App\Models\SalesFile;
use App\Services\Pdf\SalesPdfGenerator;
use App\Services\Sales\SalesCustomerOutputOptions;
use App\Support\SalesPdfGenerationContext;
use App\Support\StoragePaths;
use RuntimeException;

class SalesPdfMessengerUploadPreparer
{
    public function resolveAbsolutePath(SalesFile $salesFile): string
    {
        $this->ensureCustomerPdfExists($salesFile);

        $customerAbs = StoragePaths::absolutePath((string) $salesFile->pdf_path);
        if (! is_file($customerAbs)) {
            throw new RuntimeException('فایل PDF روی دیسک نیست.');
        }

        $maxBytes = max(1_048_576, (int) config('barbin.messenger.max_document_bytes', 8_388_608));
        if (filesize($customerAbs) <= $maxBytes) {
            return $customerAbs;
        }

        return $this->messengerPdfAbsolute($salesFile, $maxBytes);
    }

    private function ensureCustomerPdfExists(SalesFile $salesFile): void
    {
        if ($salesFile->pdf_path && StoragePaths::exists($salesFile->pdf_path)) {
            return;
        }

        app(SalesPdfGenerator::class)->generate($salesFile);
        $salesFile->refresh();
    }

    private function messengerPdfAbsolute(SalesFile $salesFile, int $maxBytes): string
    {
        $widthKey = 'barbin.pdf.messenger.catalog_image_max_width';
        $dpiKey = 'barbin.pdf.messenger.catalog_max_image_dpi';
        $savedWidth = (int) config($widthKey, 1600);
        $savedDpi = (int) config($dpiKey, 320);

        $relative = null;

        try {
            for ($attempt = 0; $attempt < 2; $attempt++) {
                if ($attempt === 1) {
                    config([
                        $widthKey => max(800, $savedWidth - 400),
                        $dpiKey => max(200, $savedDpi - 60),
                    ]);
                }

                $relative = SalesPdfGenerationContext::using(
                    'messenger',
                    fn () => app(SalesPdfGenerator::class)->generateMessengerCopy(
                        $salesFile,
                        SalesCustomerOutputOptions::fromSalesFile($salesFile),
                    ),
                );
                $absolute = StoragePaths::absolutePath($relative);
                if (is_file($absolute) && filesize($absolute) <= $maxBytes) {
                    return $absolute;
                }
            }
        } finally {
            config([
                $widthKey => $savedWidth,
                $dpiKey => $savedDpi,
            ]);
        }

        $absolute = StoragePaths::absolutePath((string) $relative);
        if (! is_file($absolute)) {
            throw new RuntimeException('ساخت PDF سبک برای ارسال پیام‌رسان ممکن نشد.');
        }

        return $absolute;
    }
}