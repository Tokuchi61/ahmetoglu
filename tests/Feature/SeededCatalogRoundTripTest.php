<?php

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductSpreadsheetExport;
use App\Services\ProductTransferService;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('product_images');
    Storage::fake('category_images');
    Storage::fake('product_documents');
    config(['media-library.image_generators' => []]);
    $this->seed(ProductCatalogSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->actingAs($user);
});

test('all 200 seeded products preserve UUIDs media alt texts SEO and specifications through the database queue', function (string $format) {
    $snapshot = seededCatalogSnapshot();
    $transfers = app(ProductTransferService::class);
    $export = $transfers->queueExport(auth()->user(), $format, 200, 0);
    runSeededTransfer();
    expect($export->fresh()->status)->toBe('completed')->and($export->fresh()->processed_rows)->toBe(200);
    $filename = 'round-trip.'.$format;
    Storage::disk('local')->copy($export->path, 'import/'.$filename);
    foreach (Product::with('media')->get() as $product) {
        $product->update([
            'meta_title' => 'Changed', 'meta_description' => 'Changed', 'focus_keyword' => 'Changed',
            'og_title' => 'Changed', 'og_description' => 'Changed', 'og_image_alt' => 'Changed',
            'canonical_url' => 'https://example.test/changed', 'is_indexable' => 0,
            'is_followable' => 0, 'use_title_suffix' => false, 'custom_social' => false,
        ]);
        $product->specifications()->delete();
        $product->relatedProducts()->detach();
        foreach ($product->media as $media) {
            $media->setCustomProperty('alt', 'Changed')->save();
        }
    }
    $import = $transfers->queueImport(auth()->user(), null, $filename);
    runSeededTransfer();
    expect($import->fresh()->status)->toBe('completed')
        ->and($import->fresh()->processed_rows)->toBe(200)
        ->and($import->fresh()->row_errors)->toBe([])
        ->and(seededCatalogSnapshot())->toBe($snapshot);
    $this->assertDatabaseCount('products', 200);
    $this->assertDatabaseCount('media', 840);
})->with(['xlsx', 'csv']);

test('foreign media metadata is reported as a row error without deleting existing images or changing SEO', function () {
    $snapshot = seededCatalogSnapshot();
    $products = Product::with('media')->take(2)->get();
    $product = $products[0];
    $foreignMedia = $products[1]->getFirstMedia('gallery');
    $stream = fopen('php://temp', 'w+');
    fputcsv($stream, ['product_code', 'name', 'product_uuid', 'meta_title', 'media_metadata'], escape: '');
    fputcsv($stream, [$product->product_code, 'Changed', $product->uuid, 'Changed', json_encode([[
        'uuid' => $foreignMedia->uuid, 'checksum' => $foreignMedia->original_checksum,
        'collection' => 'gallery', 'name' => 'Wrong owner', 'alt' => 'Wrong owner', 'order' => 1,
    ]], JSON_THROW_ON_ERROR)], escape: '');
    rewind($stream);
    Storage::disk('local')->put('import/foreign.csv', stream_get_contents($stream));
    fclose($stream);
    $import = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'foreign.csv');
    runSeededTransfer();
    expect($import->fresh()->status)->toBe('completed')
        ->and($import->fresh()->row_errors)->toHaveCount(1)
        ->and($import->fresh()->row_errors[0]['row'])->toBe(2)
        ->and(seededCatalogSnapshot())->toBe($snapshot);
});

/** The functional worker shares the fixture process; isolated benchmarks measure production memory. */
function runSeededTransfer(): void
{
    expect(Artisan::call('queue:work', [
        'connection' => 'product-transfers', '--queue' => 'product-transfers,product-media', '--stop-when-empty' => true, '--sleep' => 0,
        '--memory' => 512,
    ]))->toBe(0);
    expect(DB::table('failed_jobs')->value('exception'))->toBeNull();
}

/** @return array<string, mixed> */
function seededCatalogSnapshot(): array
{
    return Product::with(['media', 'specifications', 'relatedProducts', 'categories'])->orderBy('id')->get()
        ->mapWithKeys(fn (Product $product): array => [$product->uuid => [
            'fields' => $product->only([...ProductSpreadsheetExport::SEO_FIELDS, 'product_code', 'name', 'slug', 'description', 'short_description']),
            'categories' => $product->categories->pluck('slug')->sort()->values()->all(),
            'specifications' => $product->specifications->map->only(['name', 'value', 'sort_order'])->all(),
            'related' => $product->relatedProducts->pluck('uuid')->sort()->values()->all(),
            'media' => $product->media->sortBy('uuid')->map(fn ($media): array => [
                'uuid' => $media->uuid, 'product_uuid' => $media->product_uuid,
                'collection' => $media->collection_name, 'name' => $media->name,
                'alt' => $media->getCustomProperty('alt'), 'checksum' => hash_file('sha256', $media->getPath()),
            ])->values()->all(),
        ]])->all();
}
