<?php

use App\Filament\Pages\ManageDataFiles;
use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\Role;
use App\Models\User;
use App\Services\BackupHistory;
use App\Services\CatalogIdentityService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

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

test('panel ZIP kapsamını iki yönde uygular ve tamamlanan geçmişi çıktısıyla siler', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    Category::factory()->create(['slug' => 'kaynak-kategori', 'name' => 'Kaynak kategori']);
    $product = Product::factory()->create();
    $disk = Storage::disk('local');
    $worker = ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--sleep' => 0];

    $exportScreen = Livewire::test(ManageDataFiles::class)->set('activeTab', 'export')
        ->fillForm(['format' => 'zip', 'scopes' => ['categories', 'products']], 'exportForm')
        ->call('startExport')->assertHasNoErrors();
    $export = ProductTransfer::where('direction', 'export')->sole();
    Artisan::call('queue:work', $worker);
    expect($export->fresh()->status)->toBe('completed');
    $zip = new ZipArchive;
    expect($zip->open($disk->path($export->path)))->toBeTrue();
    $manifest = json_decode($zip->getFromName('catalog-package.json'), true, flags: JSON_THROW_ON_ERROR);
    $zip->close();
    expect($manifest['scopes'])->toBe(['categories', 'products'])->and($manifest['settings'])->toBe([]);

    $disk->copy($export->path, 'import/paket.zip');
    $product->update(['name' => 'Hedef ürün']);
    Category::where('slug', 'kaynak-kategori')->firstOrFail()->update(['name' => 'Hedef kategori']);
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')
        ->fillForm(['source' => 'package', 'packageFile' => 'paket.zip', 'scopes' => ['categories']], 'importForm')
        ->call('startImport')->assertHasNoErrors();
    Artisan::call('queue:work', $worker);
    expect(ProductTransfer::where('direction', 'import')->sole()->status)->toBe('completed')
        ->and($product->fresh()->name)->toBe('Hedef ürün')
        ->and(Category::where('slug', 'kaynak-kategori')->value('name'))->toBe('Kaynak kategori');

    $exportScreen->call('$refresh')->callAction('deleteTransfer', arguments: ['id' => $export->id])->assertHasNoErrors();
    $this->assertDatabaseMissing('product_transfers', ['id' => $export->id]);
    $disk->assertMissing($export->path);
});

test('panel özel dosyayı ve tamamlanan yedek kaydını siler çalışan yedeği korur', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    $disk = Storage::disk('local');
    $disk->put('import/paket.zip', 'paket');
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')
        ->callTableAction('deleteDataFile', 'paket.zip')->assertHasNoErrors();
    $disk->assertMissing('import/paket.zip');

    $history = app(BackupHistory::class);
    $pending = $history->register(['database'], 'Bekleyen', null);
    $completed = $history->record($history->register(['database'], 'Tamamlanan', null), 'completed', 'Doğrulandı', ['bytes' => 5]);
    $disk->put('backup/'.$completed['filename'], 'yedek');
    $page = Livewire::test(ManageDataFiles::class);
    $page->assertTableActionHidden('deleteDataFile', $pending['filename'])
        ->callTableAction('deleteDataFile', $completed['filename'])->assertHasNoErrors();
    expect($history->find($completed['id']))->toBeNull()
        ->and($history->find($pending['id'])['status'])->toBe('pending');
    $disk->assertMissing('backup/'.$completed['filename']);
});
