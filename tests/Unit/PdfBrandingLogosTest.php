<?php

namespace Tests\Unit;

use App\Support\PdfBrandingLogos;
use Tests\TestCase;

class PdfBrandingLogosTest extends TestCase
{
    public function test_normalize_json_string_paths(): void
    {
        $json = '["branding/a.png","branding/b.png"]';

        $this->assertSame(
            ['branding/a.png', 'branding/b.png'],
            PdfBrandingLogos::normalizePathList($json),
        );
    }
}
