<?php

use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Product;
use App\Services\CatalogIdentityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['local', 'public', 'product_images', 'category_images', 'product_documents'] as $disk) {
        Storage::fake($disk);
    }
    config(['media-library.image_generators' => [], 'app.url' => 'https://yerel.example.test']);
});

test('katalog ZIP paketi kategori ağacını ürün ve medya kimliklerini ve site ayarlarını taşır', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->for($parent, 'parent')->create();
    $product = Product::factory()->for($child)->create(['product_code' => 'PAKET-01']);
    $product->update(['canonical_url' => config('app.url').route('product.show', $product->slug, false)]);
    $image = $product->addMedia(UploadedFile::fake()->image('kapak.png'))->toMediaCollection('gallery');
    $cover = $child->addMedia(UploadedFile::fake()->image('kategori.png'))->toMediaCollection('cover');
    $productId = $product->id;
    $productUuid = $product->uuid;
    $imageId = $image->id;
    $parentId = $parent->id;
    $branding = 'site-branding/logo.png';
    $logo = UploadedFile::fake()->image('logo.png');
    Storage::disk('public')->put($branding, file_get_contents($logo->getPathname()));
    DB::table('settings')->where('group', 'branding')->where('name', 'site_logo')->update(['payload' => json_encode($branding)]);
    DB::table('settings')->where('group', 'general')->where('name', 'site_name')->update(['payload' => json_encode('Aktarılan Site')]);

    $this->artisan('catalog:package', ['operation' => 'export', 'archive' => 'katalog.zip'])->assertSuccessful();
    $disk = Storage::disk('local');
    $disk->copy('export/katalog.zip', 'import/katalog.zip');

    // Keep one old SQL media row to reproduce a valid UUID paired with a stale numeric owner ID.
    DB::table('media')->where('id', $cover->id)->delete();
    DB::table('products')->where('id', $productId)->delete();
    DB::table('categories')->where('id', $child->id)->delete();
    DB::table('categories')->where('id', $parentId)->delete();
    Storage::disk('public')->delete($branding);
    DB::table('settings')->where('group', 'general')->where('name', 'site_name')->update(['payload' => json_encode('Hedef Site')]);
    $unrelated = Product::factory()->create(['product_code' => 'HEDEF-01']);

    $arguments = ['operation' => 'import', 'archive' => 'katalog.zip'];
    $this->artisan('catalog:package', $arguments)->assertSuccessful();
    $this->artisan('catalog:package', $arguments)->assertSuccessful();

    $restored = Product::where('uuid', $productUuid)->sole();
    $restoredImage = CatalogMedia::where('uuid', $image->uuid)->sole();
    expect($restored->id)->not->toBe($productId)
        ->and($restored->canonical_url)->toBeNull()
        ->and($restored->category->slug)->toBe($child->slug)
        ->and($restored->category->parent->slug)->toBe($parent->slug)
        ->and($restored->category->parent->id)->not->toBe($parentId)
        ->and($restoredImage->id)->toBe($imageId)
        ->and($restoredImage->model_id)->toBe($restored->id)
        ->and(app(CatalogIdentityService::class)->reference($restored, $restoredImage)['checksum'])->toBe($image->original_checksum)
        ->and(Product::find($unrelated->id)?->uuid)->toBe($unrelated->uuid)
        ->and(json_decode(DB::table('settings')->where('group', 'general')->where('name', 'site_name')->value('payload'), true))->toBe('Aktarılan Site');
    Storage::disk('public')->assertExists($branding);
    $this->assertDatabaseCount('media', 2);
});

test('paketteki görsel özeti bozulduğunda içe aktarma yazmadan durur', function () {
    $product = Product::factory()->create(['name' => 'Kaynak']);
    $image = $product->addMedia(UploadedFile::fake()->image('kapak.png'))->toMediaCollection('gallery');
    $this->artisan('catalog:package', ['operation' => 'export', 'archive' => 'katalog.zip'])->assertSuccessful();
    $disk = Storage::disk('local');
    $disk->copy('export/katalog.zip', 'import/katalog.zip');
    $zip = new ZipArchive;
    expect($zip->open($disk->path('import/katalog.zip')))->toBeTrue();
    $zip->addFromString('media/'.$image->uuid.'/kapak.png', 'değiştirilen dosya');
    $zip->close();
    $product->update(['name' => 'Hedef']);

    $this->artisan('catalog:package', ['operation' => 'import', 'archive' => 'katalog.zip'])
        ->expectsOutputToContain('uyuşmuyor')->assertFailed();

    expect($product->fresh()->name)->toBe('Hedef');
});
