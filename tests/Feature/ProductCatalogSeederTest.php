<?php

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('örnek katalog tekrar yüklendiğinde üç kategoride on beşer ürün ve aynı görseller korunur', function () {
    config(['media-library.image_generators' => []]);
    $categories = Storage::fake('category_images');
    $products = Storage::fake('product_images');

    $this->seed(ProductCatalogSeeder::class);
    $this->assertDatabaseCount('products', 45);
    $this->assertDatabaseCount('media', 93);
    $first = Product::where('product_code', 'DEMO-KBL-01')->sole();
    $first->update(['name' => 'Düzenlenen ürün']);
    $this->seed(ProductCatalogSeeder::class);

    expect($first->refresh()->name)->toBe('Düzenlenen ürün');
    expect(Category::publiclyVisible()->withCount('products')->get()->pluck('products_count')->all())->toBe([15, 15, 15]);
    $this->assertDatabaseCount('categories', 3);
    $this->assertDatabaseCount('products', 45);
    $this->assertDatabaseCount('category_product', 45);
    $this->assertDatabaseCount('product_attributes', 90);
    $this->assertDatabaseCount('media', 93);
    foreach (Category::with('media')->get() as $category) {
        $categories->assertExists($category->getFirstMedia('cover')->getPathRelativeToRoot());
    }

    $catalog = Product::publiclyVisible()->with('media')->get();
    expect($catalog)->toHaveCount(45);
    expect($catalog->where('is_featured', true))->toHaveCount(3);
    foreach ($catalog as $product) {
        $gallery = $product->getMedia('gallery');
        expect($gallery->pluck('file_name')->all())->toBe(['catalog-sample.webp', 'electrical-panel.webp']);
        foreach ($gallery as $image) {
            $products->assertExists($image->getPathRelativeToRoot());
        }
    }
});
