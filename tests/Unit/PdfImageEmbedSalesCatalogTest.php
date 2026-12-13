<?php

namespace Tests\Unit;

use App\Support\PdfImageEmbed;
use Tests\TestCase;

class PdfImageEmbedSalesCatalogTest extends TestCase
{
    public function test_layout_uses_higher_dpi_for_large_native_images(): void
    {
        $path = $this->createTestJpeg(2000, 1500);

        $layout = PdfImageEmbed::layoutForSalesCard($path, 320, 240);

        $this->assertGreaterThan(200, $layout['dpi']);
        $this->assertGreaterThan(50, $layout['width_mm']);
        $this->assertGreaterThan(30, $layout['height_mm']);

        @unlink($path);
    }

    private function createTestJpeg(int $width, int $height): string
    {
        $file = tempnam(sys_get_temp_dir(), 'barbin_pdf_img_').'.jpg';
        $image = imagecreatetruecolor($width, $height);
        imagejpeg($image, $file, 90);
        imagedestroy($image);

        return $file;
    }
}