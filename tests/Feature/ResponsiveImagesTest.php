<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Slide;
use App\Services\ResponsiveImageService;
use App\Settings\BrandingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('logo küçültülür orijinali korunur ve içerik değiştiğinde adres yenilenir', function () {
    $disk = Storage::fake('public');
    $file = UploadedFile::fake()->image('logo.png', 2172, 724);
    $disk->put('site-branding/logo.png', file_get_contents($file->getRealPath()));
    $original = $disk->get('site-branding/logo.png');
    $branding = app(BrandingSettings::class);
    $branding->site_logo = 'site-branding/logo.png';

    $image = $branding->imageSources('site_logo');

    $outputs = $disk->files('images/optimized');
    expect($outputs)->toHaveCount(3);
    foreach ($outputs as $path) {
        $dimensions = getimagesize($disk->path($path));
        expect($dimensions[0])->toBeIn([216, 432, 648]);
        expect($dimensions[2])->toBe(IMAGETYPE_WEBP);
        expect($dimensions[0] / $dimensions[1])->toBe(3);
        expect($disk->size($path))->toBeLessThan(strlen($original));
    }
    expect($disk->get('site-branding/logo.png'))->toBe($original);
    expect($image['srcset'])->toContain('216w', '432w', '648w');
    expect($branding->imageSources('site_logo'))->toEqual($image);
    expect($disk->files('images/optimized'))->toHaveCount(3);
    $replacement = UploadedFile::fake()->image('replacement.png', 1200, 400);
    $disk->put('site-branding/logo.png', file_get_contents($replacement->getRealPath()));
    expect($branding->imageSources('site_logo')['src'])->not->toBe($image['src']);
});

test('küçük görsel büyütülmez ve desteklenmeyen kaynak özgün adrese döner', function () {
    $disk = Storage::fake('public');
    $file = UploadedFile::fake()->image('small.png', 90, 30);
    $disk->put('small.png', file_get_contents($file->getRealPath()));
    $disk->put('invalid.png', 'invalid');
    $service = app(ResponsiveImageService::class);

    $image = $service->make($disk->path('small.png'), '/small.png', [216, 432, 648]);

    expect($image['srcset'])->toEndWith('90w');
    expect($disk->files('images/optimized'))->toHaveCount(1);
    expect($service->make($disk->path('invalid.png'), '/invalid.png', [216]))
        ->toEqual(['src' => '/invalid.png', 'srcset' => '', 'width' => 0, 'height' => 0]);
    expect($service->make($disk->path('missing.png'), '/missing.png', [216])['src'])->toBe('/missing.png');
});

test('ana görsel ön yüklemesi mobil ve masaüstü kaynaklarıyla eşleşir', function () {
    Storage::fake('public');
    $slide = Slide::factory()->create(['is_active' => true, 'sort_order' => 0]);
    $image = $slide->backgroundImage();

    $response = $this->get(route('home'))->assertOk();

    $response->assertSee('imagesrcset="'.e($image['srcset']).'"', false)
        ->assertSee('srcset="'.e($image['srcset']).'" sizes="100vw"', false)
        ->assertSee('loading="eager" fetchpriority="high"', false);
    expect(substr_count($response->getContent(), 'rel="preload" as="image"'))->toBe(1);
});

test('ürün listesinin ön yüklemesi kartın küçük görsel kaynaklarıyla eşleşir', function () {
    Storage::fake('public');
    Storage::fake('product_images');
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $product->addMedia(public_path('images/home/catalog-sample.webp'))->preservingOriginal()->toMediaCollection('gallery');
    $image = $product->fresh()->coverImage();

    $response = $this->get(route('product.index'))->assertOk();

    $response->assertSee('imagesrcset="'.e($image['srcset']).'"', false)
        ->assertSee('srcset="'.e($image['srcset']).'"', false)
        ->assertSee('180w', false)->assertSee('360w', false);
});

test('mevcut görseller kuyruk veya dış süreç başlatmadan hazırlanır', function () {
    $disk = Storage::fake('public');

    $this->artisan('images:optimize')->assertSuccessful();

    expect($disk->files('images/optimized'))->not->toBeEmpty();
});
