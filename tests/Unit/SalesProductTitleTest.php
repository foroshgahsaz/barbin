<?php

namespace Tests\Unit;

use App\Support\SalesProductTitle;
use Tests\TestCase;

class SalesProductTitleTest extends TestCase
{
    public function test_family_title_strips_variant_suffixes(): void
    {
        $full = 'هرمیتاژ نیوبن 109پارچه 12نفره روهان';

        $this->assertSame('هرمیتاژ نیوبن روهان', SalesProductTitle::family($full));
    }

    public function test_variant_labels_from_description(): void
    {
        $labels = SalesProductTitle::variantLabels('هرمیتاژ نیوبن 29پارچه 6نفره روهان');

        $this->assertSame('۲۹', $labels['pieces']);
        $this->assertSame('۶', $labels['persons']);
    }
}
