<?php

use App\Models\CatalogMedia;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(DatabaseMigrations::class);

test('the identity migration preserves populated legacy product and media records and files', function () {
    Storage::fake('product_images');
    $product = Product::factory()->create(['product_code' => 'LEGACY']);
    $media = $product->addMedia(UploadedFile::fake()->image('legacy.png'))->toMediaCollection('gallery');
    $withoutUuid = $product->addMedia(UploadedFile::fake()->image('legacy-null.png'))->toMediaCollection('gallery');
    $path = $media->getPathRelativeToRoot();
    $uuid = $media->uuid;

    $migration = require database_path('migrations/2026_12_19_194712_add_catalog_identity_to_products_and_media.php');
    $migration->down();
    DB::table('media')->where('id', $withoutUuid->id)->update(['uuid' => null]);
    $oldProducts = DB::table('products')->get()->map(fn ($row): array => (array) $row)->all();
    $oldMedia = DB::table('media')->get()->map(fn ($row): array => (array) $row)->all();
    $migration->up();

    $upgraded = Product::findOrFail($product->id);
    $upgradedMedia = CatalogMedia::findOrFail($media->id);
    expect(Str::isUuid($upgraded->uuid))->toBeTrue()
        ->and($upgradedMedia->uuid)->toBe($uuid)
        ->and($upgradedMedia->product_uuid)->toBe($upgraded->uuid)
        ->and($upgradedMedia->getPathRelativeToRoot())->toBe($path);
    foreach ($oldProducts as $row) {
        expect(DB::table('products')->where('id', $row['id'])->first())->toMatchArray($row);
    }
    foreach ($oldMedia as $row) {
        if ($row['uuid'] === null) {
            unset($row['uuid']);
        }
        expect(DB::table('media')->where('id', $row['id'])->first())->toMatchArray($row);
    }
    expect(Str::isUuid(CatalogMedia::findOrFail($withoutUuid->id)->uuid))->toBeTrue();

    $this->artisan('catalog:identity-backfill')->assertExitCode(0);
    $checksum = $upgradedMedia->fresh()->original_checksum;
    expect($checksum)->toBe(hash_file('sha256', Storage::disk('product_images')->path($path)));
    $this->artisan('catalog:identity-backfill')->assertExitCode(0);
    $migration->up();
    expect($upgradedMedia->fresh()->uuid)->toBe($uuid)
        ->and($upgraded->fresh()->uuid)->toBe($upgraded->uuid)
        ->and($upgradedMedia->fresh()->original_checksum)->toBe($checksum);
    Storage::disk('product_images')->assertExists($path);
});
