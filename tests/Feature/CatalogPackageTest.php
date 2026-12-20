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
use App\Services\CatalogSpreadsheet;
use App\Services\DataBackupService;
use App\Services\DataFileBrowser;
use App\Services\ProductTransferService;
use App\Settings\GeneralSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\LaravelSettings\Support\SettingsCacheFactory;

uses(RefreshDatabase::class);

test('iptal edilen aktarım ve yedek kuyruktan alındığında yeniden başlamaz', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $user = User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->actingAs($user);
    Storage::disk('local')->put('import/iptal.csv', "product_code,name\nCANCEL-1,İptal\n");
    $transfer = app(ProductTransferService::class)->queueImport($user, null, 'iptal.csv');
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')
        ->callAction('cancelTransfer', arguments: ['id' => $transfer->id])->assertHasNoErrors();
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--sleep' => 0]);
    expect($transfer->fresh()->status)->toBe('cancelled')->and(Product::count())->toBe(0);

    $history = app(BackupHistory::class);
    $backup = $history->register(['database'], 'İptal', $user->id);
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'backup')
        ->callTableAction('cancelBackup', $backup['filename'])->assertHasNoErrors();
    expect($history->find($backup['id'])['status'])->toBe('cancelled')
        ->and(app(DataBackupService::class)->run($backup['id']))->toBeTrue();
});

test('çalışan aktarım iptal edildiğinde kaydedilmiş satır korunur sonraki satır işlenmez', function () {
    $user = User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    Storage::disk('local')->put('import/iptal-calisan.csv', "product_code,name\nCANCEL-1,Birinci\nCANCEL-2,İkinci\n");
    $transfer = app(ProductTransferService::class)->queueImport($user, null, 'iptal-calisan.csv');
    Event::listen('eloquent.created: '.Product::class, function () use ($transfer): void {
        app(DataFileBrowser::class)->cancelTransfer('import', $transfer->id);
    });
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--sleep' => 0]);

    expect($transfer->fresh()->status)->toBe('cancelled')
        ->and(Product::query()->sole()->product_code)->toBe('CANCEL-1');
});

beforeEach(function () {
    foreach (['local', 'public', 'product_images', 'category_images', 'product_documents'] as $disk) {
        Storage::fake($disk);
    }
    config(['media-library.image_generators' => [], 'app.url' => 'https://yerel.example.test']);
});

test('ayar aktarımı hedef sitede önceden önbelleğe alınmış ayar değerlerini temizler', function () {
    $settings = DB::table('settings')->where('group', 'general')->where('name', 'site_name');
    $settings->update(['payload' => json_encode('Kaynak Site')]);
    $disk = Storage::disk('local');
    $path = $disk->path('ayarlar.csv');
    $files = app(CatalogSpreadsheet::class)->export($path, 'csv', ['settings']);
    $settings->update(['payload' => json_encode('Hedef Site')]);
    app()->forgetInstance(GeneralSettings::class);
    $cache = app(SettingsCacheFactory::class)->build();
    $cache->clear();
    expect(app(GeneralSettings::class)->site_name)->toBe('Hedef Site')
        ->and($cache->get(GeneralSettings::class)->site_name)->toBe('Hedef Site');

    app(CatalogSpreadsheet::class)->import($disk->path($files[0]['filename']), 'csv');

    expect(json_decode($settings->value('payload'), flags: JSON_THROW_ON_ERROR))->toBe('Kaynak Site')
        ->and($cache->get(GeneralSettings::class))->toBeNull();
    app()->forgetInstance(GeneralSettings::class);
    expect(app(GeneralSettings::class)->site_name)->toBe('Kaynak Site');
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

test('panel seçilen kapsamı üç biçimde dışa aktarır ve tek tablo dosyasını içe alır', function (string $format) {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    Category::factory()->create(['slug' => 'kaynak-kategori', 'name' => 'Kaynak kategori']);
    $product = Product::factory()->create();
    $disk = Storage::disk('local');
    $worker = ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--sleep' => 0];

    $exportScreen = Livewire::test(ManageDataFiles::class)->set('activeTab', 'export')
        ->fillForm(['format' => $format, 'productMode' => 'categories'], 'exportForm')
        ->call('startExport')->assertHasNoErrors();
    $export = ProductTransfer::where('direction', 'export')->sole();
    Artisan::call('queue:work', $worker);
    expect($export->fresh()->status)->toBe('completed');
    if ($format === 'zip') {
        $zip = new ZipArchive;
        expect($zip->open($disk->path($export->path)))->toBeTrue()
            ->and($zip->numFiles)->toBe(2)
            ->and($zip->getNameIndex(0))->toMatch('/^kategoriler_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}-\d{6}\.xlsx$/')
            ->and($zip->getNameIndex(1))->toBe(str_replace('.xlsx', '.csv', $zip->getNameIndex(0)));
        $disk->put('import/paket.xlsx', $zip->getFromIndex(0));
        $zip->close();
    } else {
        $part = app(ProductTransferService::class)->exportParts($export)[0]['filename'];
        $this->get(route('admin.data-files.export', $part))->assertDownload($part);
        $disk->copy('export/'.$part, 'import/paket.'.$format);
    }
    $product->update(['name' => 'Hedef ürün']);
    Category::where('slug', 'kaynak-kategori')->firstOrFail()->update(['name' => 'Hedef kategori']);
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')
        ->fillForm(['source' => 'folder', 'file' => 'paket.'.($format === 'zip' ? 'xlsx' : $format), 'productMode' => 'categories'], 'importForm')
        ->call('startImport')->assertHasNoErrors();
    Artisan::call('queue:work', $worker);
    expect(ProductTransfer::where('direction', 'import')->sole()->status)->toBe('completed')
        ->and($product->fresh()->name)->toBe('Hedef ürün')
        ->and(Category::where('slug', 'kaynak-kategori')->value('name'))->toBe('Kaynak kategori');

    $exportScreen->call('$refresh')->callAction('deleteTransfer', arguments: ['id' => $export->id])->assertHasNoErrors();
    $this->assertDatabaseMissing('product_transfers', ['id' => $export->id]);
    $disk->assertMissing(isset($part) ? 'export/'.$part : $export->path);
})->with(['xlsx', 'csv', 'zip']);

test('tek tablo dosyası yedekten gelen görseli hedef ürün kimliğine bağlar ve belgeleri taşımaz', function (string $format) {
    $category = Category::factory()->create();
    $description = str_repeat('Uzun Türkçe açıklama ', 1800);
    $product = Product::factory()->for($category)->create([
        'product_code' => '00017',
        'name' => '=1+2',
        'description' => $description,
        'specifications' => [['name' => 'İletken', 'value' => 'Bakır', 'sort_order' => 0]],
    ]);
    $image = $product->addMedia(UploadedFile::fake()->image('resim.png'))->toMediaCollection('gallery');
    $product->addMedia(UploadedFile::fake()->createWithContent('teknik.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n"))
        ->toMediaCollection('documents');
    $oldId = $product->id;
    $uuid = $product->uuid;
    $path = Storage::disk('local')->path('katalog.'.$format);
    $tables = app(CatalogSpreadsheet::class);
    $parts = $tables->export($path, $format, ['categories', 'products', 'media', 'settings']);
    expect(array_column($parts, 'rows'))->toBe([1, 2, 49]);
    DB::table('media')->delete();
    DB::table('products')->where('id', $oldId)->delete();

    for ($attempt = 0; $attempt < 2; $attempt++) {
        foreach ($parts as $part) {
            $tables->import(dirname($path).DIRECTORY_SEPARATOR.$part['filename'], $format);
        }
    }

    $restored = Product::where('uuid', $uuid)->sole();
    $media = CatalogMedia::query()->sole();
    expect($restored->id)->not->toBe($oldId)
        ->and($restored->product_code)->toBe('00017')
        ->and($restored->name)->toBe('=1+2')
        ->and($restored->description)->toBe($description)
        ->and($restored->specifications)->toBe($product->specifications)
        ->and($media->uuid)->toBe($image->uuid)
        ->and($media->model_id)->toBe($restored->id)
        ->and($media->getPathRelativeToRoot())->toBe($image->getPathRelativeToRoot())
        ->and(app(CatalogIdentityService::class)->reference($restored, $media)['checksum'])->toBe($image->original_checksum);
    Storage::disk('product_images')->assertMissing($restored->id.'/'.$media->id.'/'.$media->file_name);
})->with(['xlsx', 'csv']);

test('panel ürün ve medya dosyasından yalnızca ürünleri görsel yedeği olmadan içe alır', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    $product = Product::factory()->create(['category_id' => null]);
    $image = $product->addMedia(UploadedFile::fake()->image('resim.png'))->toMediaCollection('gallery');
    $disk = Storage::disk('local');
    $disk->makeDirectory('import');
    $parts = app(CatalogSpreadsheet::class)->export($disk->path('import/katalog.csv'), 'csv', ['products', 'media']);
    expect($parts)->toHaveCount(1)->and($parts[0]['rows'])->toBe(2);
    DB::table('media')->where('id', $image->id)->delete();
    DB::table('products')->where('id', $product->id)->delete();
    Storage::disk('product_images')->delete($image->getPathRelativeToRoot());

    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')
        ->fillForm(['source' => 'folder', 'file' => $parts[0]['filename'], 'productMode' => 'products'], 'importForm')
        ->call('startImport')->assertHasNoErrors();
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--sleep' => 0]);

    expect(ProductTransfer::query()->sole()->status)->toBe('completed')
        ->and(Product::query()->sole()->uuid)->toBe($product->uuid)
        ->and(CatalogMedia::count())->toBe(0);
});

test('eski Excel veya CSV biçiminde ürün modu medya alanlarını işlemez', function () {
    $user = User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    Storage::disk('local')->put('import/eski.csv', "product_code,name,image_paths\nRES-1,Birinci,1/2/eksik.png\n");
    $transfer = app(ProductTransferService::class)->queueImport($user, null, 'eski.csv', withProductMedia: false);
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--sleep' => 0]);

    expect($transfer->fresh()->status)->toBe('completed')
        ->and(Product::query()->sole()->product_code)->toBe('RES-1')
        ->and(CatalogMedia::count())->toBe(0);
});

test('1000 kaydı aşan tablolar tarih ve saatle adlandırılan iki biçimli parçalara bölünür', function () {
    $records = [];
    foreach (range(1, 1001) as $index) {
        $records[] = ['name' => 'Kategori '.$index, 'slug' => 'kategori-'.$index];
    }
    foreach (array_chunk($records, 250) as $chunk) {
        DB::table('categories')->insert($chunk);
    }

    $path = Storage::disk('local')->path('katalog_2026-12-20_18-30-00-123456.zip');
    $parts = app(CatalogSpreadsheet::class)->export($path, 'zip', ['categories']);
    expect(array_column($parts, 'rows'))->toBe([1000, 1000, 1, 1])
        ->and(array_column($parts, 'filename'))->toBe([
            'kategoriler_2026-12-20_18-30-00-123456_001.xlsx',
            'kategoriler_2026-12-20_18-30-00-123456_001.csv',
            'kategoriler_2026-12-20_18-30-00-123456_002.xlsx',
            'kategoriler_2026-12-20_18-30-00-123456_002.csv',
        ]);
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue()->and($zip->numFiles)->toBe(4);
    expect($zip->getNameIndex(3))->toBe($parts[3]['filename']);
    $zip->close();
});

test('yalnızca ürün çıktısı products adıyla listelenir ve indirilir', function () {
    $user = User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->actingAs($user);
    Product::factory()->create();
    $transfers = app(ProductTransferService::class);
    $transfer = $transfers->queueCatalogExport($user, 'xlsx', ['products']);
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--sleep' => 0]);

    expect($transfer->fresh()->status)->toBe('completed')
        ->and($transfer->filename)->toMatch('/^products_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}-\d{6}\.xlsx$/')
        ->and($transfers->exportParts($transfer)[0]['filename'])->toBe($transfer->filename)
        ->and($transfers->exportParentFilenames(str_replace('.xlsx', '_002.xlsx', $transfer->filename))[0])->toBe($transfer->filename);
    $this->get(route('admin.data-files.export', $transfer->filename))->assertDownload($transfer->filename);
});

test('eski işleyici katalog biçim bilgisini bozduysa yeni data dosyası üretilmez', function () {
    $user = User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $transfer = app(ProductTransferService::class)->queueCatalogExport($user, 'xlsx', ['products']);
    DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->update([
        'payload' => json_encode(['format' => 'data', 'version' => '2', 'parts' => []]),
    ]);
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--sleep' => 0]);

    expect($transfer->fresh()->status)->toBe('failed')
        ->and($transfer->fresh()->failure_message)->toContain('Yeni bir aktarım başlatın.');
    expect(Storage::disk('local')->files('export'))->toBe([]);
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
