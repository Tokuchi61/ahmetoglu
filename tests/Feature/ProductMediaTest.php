<?php

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

uses(RefreshDatabase::class);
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
