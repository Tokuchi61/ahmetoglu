<?php

use App\Models\CatalogMedia;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(DatabaseMigrations::class);

test('consolidated migrations create UUID ownership directly and repeated integrity checks preserve it', function () {
    Storage::fake('product_images');
    $product = Product::factory()->create(['product_code' => 'BASELINE']);
    $media = $product->addMedia(UploadedFile::fake()->image('baseline.png'))->toMediaCollection('gallery');
    $path = $media->getPathRelativeToRoot();
    $uuid = $media->uuid;
    $checksum = $media->original_checksum;

    expect(Str::isUuid($product->uuid))->toBeTrue()
        ->and(Str::isUuid($uuid))->toBeTrue()
        ->and($media->product_uuid)->toBe($product->uuid)
        ->and($checksum)->toBe(hash_file('sha256', Storage::disk('product_images')->path($path)));
    $this->artisan('catalog:identity-backfill')->assertExitCode(0);
    $this->artisan('catalog:identity-backfill')->assertExitCode(0);
    expect(CatalogMedia::findOrFail($media->id)->uuid)->toBe($uuid)
        ->and($product->fresh()->uuid)->toBe($product->uuid)
        ->and($media->fresh()->original_checksum)->toBe($checksum);
    Storage::disk('product_images')->assertExists($path);
});
