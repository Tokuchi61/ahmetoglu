<?php

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('örnek katalog tekrar yüklendiğinde 20 kategori ve 200 ürünün kimlikleri korunur', function () {
    config(['media-library.image_generators' => []]);
    Storage::fake('category_images');
    Storage::fake('product_images');
    Storage::fake('product_documents');
    $this->seed(ProductCatalogSeeder::class);
    $this->assertDatabaseCount('products', 200);
    $this->assertDatabaseCount('categories', 20);
    expect(Category::whereNull('parent_id')->count())->toBe(5);
    expect(Category::whereNotNull('parent_id')->count())->toBe(15);
    $first = Product::where('product_code', 'DEMO-KBL-01')->sole();
    $uuid = $first->uuid;
    $first->update(['name' => 'Düzenlenen ürün']);
    $this->seed(ProductCatalogSeeder::class);
    expect($first->fresh()->name)->toBe('Düzenlenen ürün')->and($first->fresh()->uuid)->toBe($uuid);
    $this->assertDatabaseCount('products', 200);
    expect(Product::whereNotNull('category_id')->count())->toBe(200);
    expect(Product::all()->sum(fn (Product $product): int => count($product->specifications)))->toBe(800);
    $this->assertDatabaseCount('media', 840);
    foreach (Product::with('media')->get() as $product) {
        expect($product->meta_title)->not->toBeEmpty()
            ->and($product->canonical_url)->not->toBeEmpty()
            ->and($product->focus_keyword)->not->toBeEmpty()
            ->and($product->getMedia('gallery'))->toHaveCount(2)
            ->and($product->getMedia('social_image'))->toHaveCount(1)
            ->and($product->getMedia('documents'))->toHaveCount(1);
        foreach ($product->getMedia('gallery') as $image) {
            expect($image->getCustomProperty('alt'))->not->toBeEmpty()
                ->and($image->product_uuid)->toBe($product->uuid)
                ->and($image->original_checksum)->not->toBeEmpty();
            Storage::disk('product_images')->assertExists($image->getPathRelativeToRoot());
        }
    }
});
