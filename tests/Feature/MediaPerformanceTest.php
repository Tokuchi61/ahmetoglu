<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('örnek katalog görsellerinin dönüşümleri sınırlı sayıda üretilir ve ayrıntıda kullanılır', function () {
    $products = Storage::fake('product_images');
    $categories = Storage::fake('category_images');
    $product = Product::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);
    $product->update(['category_id' => ($category)->id]);
    $start = hrtime(true);
    foreach (['catalog-sample.webp', 'electrical-panel.webp'] as $name) {
        $product->addMedia(public_path('images/home/'.$name))->preservingOriginal()->toMediaCollection('gallery');
    }
    $category->addMedia(public_path('images/home/catalog-sample.webp'))->preservingOriginal()->toMediaCollection('cover');
    $elapsed = (hrtime(true) - $start) / 1e6;
    $bytes = $files = 0;
    foreach ([$products, $categories] as $disk) {
        foreach ($disk->allFiles() as $path) {
            $bytes += $disk->size($path);
            $files++;
        }
    }
    if (getenv('MEDIA_BENCHMARK')) {
        fprintf(STDERR, "Katalog görselleri %d dosya, %d bayt, %.1f ms\n", $files, $bytes, $elapsed);
    }
    $gallery = $product->fresh()->getMedia('gallery');
    expect($gallery)->toHaveCount(2)
        ->and($files)->toBeLessThanOrEqual(13)
        ->and($bytes)->toBeLessThan(1000000);
    $detail = $this->get(route('product.show', $product->slug))->assertOk();
    $detail->assertSee('imagesrcset="'.e($gallery->first()->getSrcset('detail')).'"', false)
        ->assertDontSee('imagesrcset="'.e($gallery->last()->getSrcset('detail')).'"', false);
    expect(substr_count($detail->getContent(), 'rel="preload" as="image"'))->toBe(1);
    foreach ($gallery as $media) {
        $srcset = $media->getSrcset('detail');
        expect($srcset)->not->toBeEmpty()->not->toContain('data:image');
        $detail->assertSee('data-srcset="'.e($srcset).'"', false);
        expect($media->responsiveImages('detail')->getFilenames())->toHaveCount(2);
    }
    $this->get(route('home'))->assertOk()->assertSee($category->fresh()->coverUrl('thumb'), false);
    $this->assertDatabaseCount('media', 3);
});

test('liste birden fazla ürünün yalnızca ilk görselini yükler ve detay tüm galeriyi korur', function () {
    Storage::fake('product_images');
    config(['media-library.image_generators' => []]);
    $root = Category::factory()->create(['is_active' => true]);
    $products = Product::factory()->count(3)->create();
    foreach ($products as $product) {
        $product->update(['category_id' => ($root)->id]);
        foreach (['catalog-sample.webp', 'electrical-panel.webp'] as $file) {
            $product->addMedia(public_path('images/home/'.$file))->preservingOriginal()->toMediaCollection('gallery');
        }
    }
    $response = $this->get('/urunler')->assertOk();
    expect(substr_count($response->getContent(), 'loading="eager" fetchpriority="high"'))->toBe(1);
    $list = $response->viewData('products');
    $image = $list->first()->coverUrl('thumb');
    foreach ([$response, $this->get(route('category.show', $root->slug))->assertOk()] as $page) {
        $page->assertSeeInOrder(['<link rel="preload" as="image" href="'.e($image).'" fetchpriority="high">', '</head>', '<img src="'.e($image).'"'], false);
    }
    $this->get('/urunler?q=bulunamayan')->assertDontSee('rel="preload" as="image"', false);
    expect($list->total())->toBe(3);
    foreach ($list as $item) {
        expect($item->relationLoaded('media'))->toBeFalse()
            ->and($item->relationLoaded('coverMedia'))->toBeTrue()
            ->and($item->coverMedia->model_id)->toBe($item->id)
            ->and($item->coverMedia->file_name)->toBe('catalog-sample.webp');
        $this->get(route('product.show', $item->slug))->assertOk()
            ->assertSee('electrical-panel.webp')->assertSee('Sonraki görsel');
    }
});
