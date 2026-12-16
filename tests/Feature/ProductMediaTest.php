<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

uses(RefreshDatabase::class);

test('katalog diskleri herkese açık depolama dizinini ve adresini kullanır', function (string $disk, string $folder) {
    $path = '10/20/urun.jpg';
    expect(config("filesystems.disks.{$disk}.root"))->toBe(storage_path("app/public/images/{$folder}"))
        ->and(parse_url(Storage::disk($disk)->url($path), PHP_URL_PATH))->toBe("/storage/images/{$folder}/{$path}");
})->with([
    ['product_images', 'product'],
    ['category_images', 'category'],
]);

test('kategori görseli ve dönüşümleri kategori diskine kaydedilir', function () {
    $disk = Storage::fake('category_images');
    $category = Category::factory()->create();
    $media = $category->addMedia(UploadedFile::fake()->image('kategori.jpg'))->toMediaCollection('cover');
    $path = $category->id.'/'.$media->id.'/';
    $disk->assertExists($path.'kategori.jpg');
    expect($disk->files($path.'conversions'))->toHaveCount(2);
});

test('görseller ayrı klasörlerde tutulur ve yumuşak silmede korunur', function () {
    $disk = Storage::fake('product_images');
    $product = Product::factory()->create();
    $upload = fn (string $collection) => $product->addMedia(UploadedFile::fake()->image('kablo.jpg', 100, 80))->toMediaCollection($collection);
    $first = $upload('gallery');
    $second = $upload('gallery');
    expect($product->fresh()->coverUrl())->toBe($first->getUrl('detail'));
    $path = $product->id.'/'.$second->id.'/';
    $disk->assertExists($path.'kablo.jpg');
    expect($disk->files($path.'responsive-images'))->not->toBeEmpty();
    expect($disk->files($path.'conversions'))->toHaveCount(2);
    $first->delete();
    $disk->assertMissing($first->getPathRelativeToRoot());
    expect($product->fresh()->coverUrl())->toBe($second->getUrl('detail'));
    $product->delete();
    $disk->assertExists($path.'kablo.jpg');
    $product->restore();
    expect($product->fresh()->getMedia('gallery'))->toHaveCount(1);
    $product->delete();
    $product->forceDelete();
    expect($disk->allFiles())->toBeEmpty();
});
test('sahte görseller kabul edilmez', function () {
    Storage::fake('product_images');
    Product::factory()->create()->addMedia(UploadedFile::fake()->createWithContent('test.jpg', 'metin'))->toMediaCollection('gallery');
})->throws(FileUnacceptableForCollection::class);
