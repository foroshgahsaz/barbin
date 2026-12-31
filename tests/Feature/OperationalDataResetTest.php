<?php

namespace Tests\Feature;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Models\CatalogProduct;
use App\Models\CartonUnit;
use App\Models\ProductImage;
use App\Models\ProductImageCode;
use App\Models\SalesFile;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Maintenance\OperationalDataResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationalDataResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_keeps_all_catalog_products_by_default(): void
    {
        $user = User::factory()->create();

        $image = ProductImage::query()->create([
            'owner_user_id' => $user->id,
            'title' => 'نمونه',
            'file_path' => 'product-images/1/sample.jpg',
            'thumbnail_path' => 'product-images/1/sample.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 100,
            'is_active' => true,
        ]);

        ProductImageCode::query()->create([
            'product_image_id' => $image->id,
            'product_code' => 'KEEP-001',
            'is_primary' => true,
        ]);

        CatalogProduct::query()->create([
            'product_code' => 'KEEP-001',
            'description' => 'با عکس',
            'product_image_id' => $image->id,
        ]);

        CatalogProduct::query()->create([
            'product_code' => 'QUEUE-002',
            'description' => 'بدون عکس',
            'product_image_id' => null,
        ]);

        $warehouse = Warehouse::query()->create([
            'code' => 'W1',
            'name' => 'تست',
            'is_central' => true,
            'is_active' => true,
        ]);

        CartonUnit::query()->create([
            'serial' => 'TEST-1',
            'product_code' => 'KEEP-001',
            'half_role' => CartonHalfRole::Single,
            'warehouse_id' => $warehouse->id,
            'status' => CartonUnitStatus::InStock,
            'received_at' => now(),
        ]);

        SalesFile::query()->create([
            'user_id' => $user->id,
            'title' => 'فایل',
            'original_filename' => 'a.xlsx',
            'source_path' => 'sales/x.xlsx',
        ]);

        $result = app(OperationalDataResetService::class)->execute(deleteGeneratedFiles: false);

        $this->assertSame(2, $result['catalog_kept']);
        $this->assertSame(0, $result['catalog_removed']);
        $this->assertSame(0, CartonUnit::query()->count());
        $this->assertSame(0, SalesFile::query()->count());
        $this->assertTrue(ProductImage::query()->whereKey($image->id)->exists());
        $this->assertTrue(CatalogProduct::query()->where('product_code', 'KEEP-001')->exists());
        $this->assertTrue(CatalogProduct::query()->where('product_code', 'QUEUE-002')->exists());
    }

    public function test_optional_flag_drops_catalog_without_image(): void
    {
        CatalogProduct::query()->create([
            'product_code' => 'DROP-1',
            'description' => 'بدون عکس',
            'product_image_id' => null,
        ]);

        $result = app(OperationalDataResetService::class)->execute(
            deleteGeneratedFiles: false,
            dropCatalogWithoutImage: true,
        );

        $this->assertSame(0, $result['catalog_kept']);
        $this->assertSame(1, $result['catalog_removed']);
    }
}