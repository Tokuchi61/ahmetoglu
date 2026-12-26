<?php

use App\Filament\Pages\ManageDataFiles;
use App\Media\CatalogPathGenerator;
use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Queries\ProductListingQuery;
use App\Services\BackupHistory;
use App\Services\CatalogPublicationService;
use App\Services\CategoryTreeService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(DatabaseMigrations::class);

beforeEach(function () {
    foreach (['local', 'public', 'product_images', 'category_images', 'product_documents'] as $disk) {
        Storage::fake($disk);
    }
    $this->publicationDirectory = storage_path('framework/testing/publication-'.bin2hex(random_bytes(6)));
});

afterEach(function () {
    File::deleteDirectory($this->publicationDirectory);
    foreach (glob($this->publicationDirectory.'.*.tmp', GLOB_ONLYDIR) ?: [] as $directory) {
        File::deleteDirectory($directory);
    }
});

test('SQL and ZIP restore grouped options SEO and ownership while keeping unrelated content', function () {
    $category = Category::factory()->create(['meta_title' => 'Şalt ve Kontrol']);
    $child = Category::factory()->create(['parent_id' => $category->id]);
    $product = Product::factory()->for($child, 'category')->create([
        'name' => 'Aynı modelin seçenekleri', 'meta_title' => 'Sigorta seçenekleri',
        'description' => '<table><tbody><tr><td>MTS-30</td><td>30 A</td></tr><tr><td>MTS-40</td><td>40 A</td></tr></tbody></table>',
        'specifications' => [['name' => 'Akım seçenekleri', 'value' => '30 A, 40 A']],
    ]);
    $media = $product->addMedia(UploadedFile::fake()->image('sigorta.png', 700, 600))
        ->withCustomProperties(['alt' => 'Model seçenekleri'])->toMediaCollection('gallery');
    $cover = $child->addMedia(UploadedFile::fake()->image('kategori.png', 500, 400))->toMediaCollection('cover');
    $page = Page::factory()->create();
    $pageMedia = $page->addMedia(UploadedFile::fake()->image('sayfa.png'))->toMediaCollection('social_image');
    $originalAttributes = $product->fresh()->getAttributes();
    $originalPath = $media->getPathRelativeToRoot();
    $originalId = $media->id;

    $this->artisan('catalog:build-publication', ['directory' => $this->publicationDirectory])->assertSuccessful();
    $manifest = json_decode(File::get($this->publicationDirectory.'/03_DOGRULAMA.json'), true, flags: JSON_THROW_ON_ERROR);
    expect($manifest['products'])->toBe(1)->and($manifest['categories'])->toBe(2)->and($manifest['media'])->toHaveCount(2)
        ->and($product->fresh()->getAttributes())->toBe($originalAttributes);
    foreach ($manifest['artifacts'] as $file => $attributes) {
        expect(hash_file('sha256', $this->publicationDirectory.'/'.$file))->toBe($attributes['sha256']);
    }

    DB::unprepared(File::get($this->publicationDirectory.'/00_ESKI_KATALOG_VERILERINI_SIL.sql'));
    Storage::disk('public')->move(dirname($pageMedia->getPathRelativeToRoot()), (string) $originalId);
    DB::table('media')->where('id', $pageMedia->id)->update(['id' => $originalId]);
    foreach (['product_images', 'category_images', 'product_documents'] as $disk) {
        Storage::disk($disk)->delete(Storage::disk($disk)->allFiles());
    }
    Storage::disk('public')->deleteDirectory('images/optimized');
    $zip = new ZipArchive;
    expect($zip->open($this->publicationDirectory.'/02_GORSELLER_VE_BELGELER.zip'))->toBeTrue();
    try {
        foreach ($manifest['files'] as $entry => $checksum) {
            $content = $zip->getFromName($entry);
            expect(hash('sha256', $content))->toBe($checksum);
            $disk = 'public';
            $relative = $entry;
            foreach (['images/product/' => 'product_images', 'images/category/' => 'category_images', 'documents/product/' => 'product_documents'] as $prefix => $candidate) {
                if (str_starts_with($entry, $prefix)) {
                    $disk = $candidate;
                    $relative = substr($entry, strlen($prefix));
                    break;
                }
            }
            Storage::disk($disk)->put($relative, $content);
        }
    } finally {
        $zip->close();
    }
    DB::unprepared(File::get($this->publicationDirectory.'/01_KATALOG.sql'));
    $restored = Product::where('uuid', $product->uuid)->firstOrFail();
    $restoredMedia = CatalogMedia::where('uuid', $media->uuid)->firstOrFail();
    expect($restored->description)->toBe($product->description)
        ->and($restored->specifications)->toBe($product->specifications)
        ->and($restored->meta_title)->toBe($product->meta_title)
        ->and($restored->category_id)->toBe($child->id)
        ->and($restoredMedia->id)->not->toBe($originalId)
        ->and($restoredMedia->product_uuid)->toBe($restored->uuid)
        ->and($restoredMedia->model_id)->toBe($restored->id)
        ->and($restoredMedia->getPathRelativeToRoot())->toBe($originalPath)
        ->and($restoredMedia->getCustomProperty(CatalogPathGenerator::DIRECTORY_PROPERTY))->toBe(dirname($originalPath))
        ->and($restoredMedia->getCustomProperty('alt'))->toBe('Model seçenekleri')
        ->and(hash_file('sha256', $restoredMedia->getPath()))->toBe($media->original_checksum)
        ->and(is_file($restoredMedia->getPath('thumb')))->toBeTrue()
        ->and(is_file($restoredMedia->getPath('detail')))->toBeTrue()
        ->and(Page::find($page->id))->not->toBeNull()
        ->and(CatalogMedia::where('uuid', $pageMedia->uuid)->value('id'))->toBe($originalId)
        ->and(is_file(CatalogMedia::where('uuid', $pageMedia->uuid)->firstOrFail()->getPath()))->toBeTrue()
        ->and(CatalogMedia::where('uuid', $cover->uuid)->value('model_id'))->toBe($child->id);
    $restoredMedia->name = 'Hostingde düzenlenen medya';
    expect($restoredMedia->save())->toBeTrue();
    DB::unprepared(File::get($this->publicationDirectory.'/00_ESKI_KATALOG_VERILERINI_SIL.sql'));
    DB::unprepared(File::get($this->publicationDirectory.'/01_KATALOG.sql'));
    expect(Product::count())->toBe(1)->and(Category::count())->toBe(2)->and(CatalogMedia::count())->toBe(3);
});

test('missing changed or incomplete media prevents publishing a usable package', function (string $failure) {
    $product = Product::factory()->for(Category::factory(), 'category')->create();
    $media = $product->addMedia(UploadedFile::fake()->image('urun.png'))->toMediaCollection('gallery');
    match ($failure) {
        'missing' => Storage::disk('product_images')->delete($media->getPathRelativeToRoot()),
        'changed' => Storage::disk('product_images')->put($media->getPathRelativeToRoot(), 'changed'),
        'conversion' => Storage::disk('product_images')->delete($media->getPathRelativeToRoot('detail')),
        'owner' => DB::table('media')->where('id', $media->id)->update(['product_uuid' => fake()->uuid()]),
        'journal' => Storage::disk('local')->put('media-lifecycle/incomplete.json', '{}'),
    };

    $this->artisan('catalog:build-publication', ['directory' => $this->publicationDirectory])->assertFailed();
    expect(is_dir($this->publicationDirectory))->toBeFalse()
        ->and(glob($this->publicationDirectory.'.*.tmp', GLOB_ONLYDIR))->toBe([]);
    expect(Product::find($product->id))->not->toBeNull();
})->with(['missing', 'changed', 'conversion', 'owner', 'journal']);

test('publication keeps drafts and refuses existing destinations production and empty catalogs', function () {
    expect(fn () => app(CatalogPublicationService::class)->build($this->publicationDirectory))->toThrow(RuntimeException::class, 'Boş katalog');
    $product = Product::factory()->for(Category::factory(), 'category')->create(['is_active' => false]);
    $manifest = app(CatalogPublicationService::class)->build($this->publicationDirectory);
    expect($manifest['products'])->toBe(1)->and($product->fresh()->is_active)->toBeFalse();
    expect(fn () => app(CatalogPublicationService::class)->build($this->publicationDirectory))->toThrow(RuntimeException::class, 'yeni bir çıktı');
    app()->instance('env', 'production');
    expect(fn () => app(CatalogPublicationService::class)->build($this->publicationDirectory.'-production'))->toThrow(RuntimeException::class, 'yerel');
    app()->instance('env', 'testing');
});

test('retired transfer routes commands jobs and tables are absent', function () {
    expect(Route::has('admin.data-files.export'))->toBeFalse()
        ->and(array_key_exists('catalog:package', Artisan::all()))->toBeFalse()
        ->and(method_exists(ManageDataFiles::class, 'startImport'))->toBeFalse()
        ->and(method_exists(ManageDataFiles::class, 'startExport'))->toBeFalse()
        ->and(config('queue.connections.product-transfers'))->toBeNull()
        ->and(config('queue.connections.product-media'))->toBeNull();
    foreach (['product_transfers', 'product_transfer_rows', 'product_transfer_media'] as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }
    $this->get('/admin/data-files/export/products.xlsx')->assertNotFound();
    $this->artisan('queue:hosted', ['queue' => 'product-transfers'])->assertExitCode(2);
});

test('grouped option codes can be searched without exposing inactive products', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->for($category, 'category')->create(['is_active' => true, 'description' => '<table><tbody><tr><td>MTS06-1001B</td><td>1 A</td></tr></tbody></table>']);
    Product::factory()->for($category, 'category')->create(['is_active' => false, 'description' => 'MTS06-1001B']);
    $tree = app(CategoryTreeService::class);
    $query = app(ProductListingQuery::class)->build($tree, null, 'MTS06-1001B', 'catalog');
    expect($query->pluck('id')->all())->toBe([$product->id]);
});

test('retirement removes only legacy transfer jobs and tables while preserving catalog data', function () {
    $product = Product::factory()->for(Category::factory(), 'category')->create();
    $old = require database_path('migrations/2026_12_19_185247_create_product_transfers_table.php');
    $old->up();
    foreach (['product-transfers', 'product-media', 'manual-backups', 'seo'] as $queue) {
        DB::table('jobs')->insert(['queue' => $queue, 'payload' => '{}', 'attempts' => 0, 'available_at' => time(), 'created_at' => time()]);
        DB::table('failed_jobs')->insert(['uuid' => fake()->uuid(), 'connection' => 'database', 'queue' => $queue, 'payload' => '{}', 'exception' => 'legacy']);
    }
    $retirement = require database_path('migrations/2026_12_26_214437_retire_product_transfer_tables.php');
    $retirement->up();
    expect(DB::table('jobs')->orderBy('queue')->pluck('queue')->all())->toBe(['manual-backups', 'seo'])
        ->and(DB::table('failed_jobs')->orderBy('queue')->pluck('queue')->all())->toBe(['manual-backups', 'seo'])
        ->and(Product::find($product->id)?->uuid)->toBe($product->uuid)
        ->and(Schema::hasTable('product_transfers'))->toBeFalse();
    $retirement->down();
    expect(Schema::hasColumn('product_transfer_media', 'product_uuid'))->toBeTrue();
    $retirement->up();
});

test('backup deletion and cancellation remain available after retiring transfers', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    $history = app(BackupHistory::class);
    $pending = $history->register(['database'], 'Bekleyen', null);
    $completed = $history->record($history->register(['database'], 'Tamamlanan', null), 'completed', 'Doğrulandı', ['bytes' => 5]);
    Storage::disk('local')->put('backup/'.$completed['filename'], 'yedek');

    Livewire::test(ManageDataFiles::class)
        ->assertTableActionHidden('deleteDataFile', $pending['filename'])
        ->callTableAction('deleteDataFile', $completed['filename'])->assertHasNoErrors()
        ->callTableAction('cancelBackup', $pending['filename'])->assertHasNoErrors();

    expect($history->find($completed['id']))->toBeNull()
        ->and($history->find($pending['id'])['status'])->toBe('cancelled');
    Storage::disk('local')->assertMissing('backup/'.$completed['filename']);
});
