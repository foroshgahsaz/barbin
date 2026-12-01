<?php

namespace Tests\Unit;

use App\Enums\StockMatchStatus;
use App\Models\SalesFileItem;
use App\Support\SalesPdfCardGrouper;
use Tests\TestCase;

class SalesPdfCardGrouperTest extends TestCase
{
    public function test_groups_variants_with_same_image(): void
    {
        $a = new SalesFileItem([
            'row_number' => 1,
            'product_code' => '150110912002',
            'description' => 'هرمیتاژ نیوبن 109پارچه 12نفره روهان',
            'price' => 659934000,
            'stock_quantity' => 16,
            'stock_status' => StockMatchStatus::Matched,
        ]);
        $b = new SalesFileItem([
            'row_number' => 2,
            'product_code' => '150102906002',
            'description' => 'هرمیتاژ نیوبن 29پارچه 6نفره روهان',
            'price' => 198198000,
            'stock_quantity' => 16,
            'stock_status' => StockMatchStatus::Matched,
        ]);

        $image = '/tmp/shared-product.jpg';
        $map = [
            '150110912002' => $image,
        ];

        $cards = SalesPdfCardGrouper::group([$a, $b], $map);

        $this->assertCount(1, $cards);
        $this->assertSame('هرمیتاژ نیوبن روهان', $cards[0]['title']);
        $this->assertSame($image, $cards[0]['image_path']);
        $this->assertCount(2, $cards[0]['variants']);
    }
}
