<?php

namespace Tests\Feature;

use App\Filament\Resources\CatalogProductResource\Pages\EditCatalogProduct;
use App\Models\CatalogProduct;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogProductImageEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_page_replaces_product_image_on_save(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('barbin');
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@barbin.local')->firstOrFail();

        $original = ProductImage::query()->create([
            'owner_user_id' => $admin->id,
            'title' => 'قدیمی',
            'file_path' => 'product-images/'.$admin->id.'/old.jpg',
            'thumbnail_path' => 'product-images/'.$admin->id.'/old.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1200,
            'is_active' => true,
        ]);

        $product = CatalogProduct::query()->create([
            'product_code' => '002',
            'description' => 'کالا',
            'unit' => 'عدد',
            'product_image_id' => $original->id,
        ]);

        $upload = UploadedFile::fake()->image('replacement.jpg', 80, 80);

        Livewire::actingAs($admin)
            ->test(EditCatalogProduct::class, ['record' => $product->getKey()])
            ->fillForm([
                'product_code' => '002',
                'description' => 'کالا',
                'unit' => 'عدد',
            ])
            ->upload('data.new_upload', [$upload])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();

        $this->assertNotNull($product->product_image_id);
        $this->assertNotSame($original->id, $product->product_image_id);
        $this->assertTrue(
            ProductImage::query()->whereKey($product->product_image_id)->exists(),
        );
    }

    public function test_upload_state_reader_accepts_uuid_keyed_filament_files(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');

        $admin = User::query()->where('email', 'admin@barbin.local')->firstOrFail();
        $product = CatalogProduct::query()->create([
            'product_code' => '002',
            'description' => 'کالا',
            'unit' => 'عدد',
            'product_image_id' => null,
        ]);

        $upload = UploadedFile::fake()->image('replacement.jpg', 80, 80);

        $image = app(\App\Services\Catalog\CatalogProductImageService::class)->attachFromUploadState(
            $product,
            ['6f1c2a9e-4b77-4d2a-9c1e-0a8b7d6c5e4f' => $upload],
            $admin->id,
        );

        $this->assertNotNull($image);
        $this->assertSame($image->id, $product->fresh()->product_image_id);
    }

    public function test_product_image_is_served_from_storage_fallback_route(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('product-images/1/preview.jpg', 'fake-image');

        $this->get('/storage/product-images/1/preview.jpg')
            ->assertOk();
    }
}
