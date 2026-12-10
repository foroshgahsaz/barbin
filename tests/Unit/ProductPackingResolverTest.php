<?php

namespace Tests\Unit;

use App\Enums\WarehousePackingType;
use App\Services\Warehouse\ProductPackingResolver;
use Tests\TestCase;

class ProductPackingResolverTest extends TestCase
{
    public function test_suggests_two_carton_from_description(): void
    {
        $resolver = new ProductPackingResolver;
        $s = $resolver->suggestFromDescription('فالکن 110پارچه(79+31) 12نفره');

        $this->assertSame(WarehousePackingType::TwoCarton, $s['packing_type']);
        $this->assertSame(31, $s['small_pieces']);
        $this->assertSame(79, $s['large_pieces']);
    }

    public function test_suggests_single_without_parens(): void
    {
        $resolver = new ProductPackingResolver;
        $s = $resolver->suggestFromDescription('لورین 29پارچه 6نفره');

        $this->assertSame(WarehousePackingType::Single, $s['packing_type']);
    }
}