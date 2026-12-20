<?php

use App\Filament\Pages\ManageDataFiles;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductSpreadsheetImport;
use App\Services\ProductTransferService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('product_images');
    config(['livewire.temporary_file_upload.disk' => 'local']);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->actingAs($admin);
});

test('the import tab can select a private CSV and reports rejected rows', function () {
    $images = Storage::disk('product_images');
    $uuid = (string) Str::uuid();
    $incoming = "incoming/{$uuid}/item.png";
    $image = UploadedFile::fake()->image('item.png');
    $images->put($incoming, file_get_contents($image->getRealPath()));
    $images->put('incoming/corrupt.png', 'not an image');
    Storage::disk('local')->put('import/urunler.csv', implode("\n", [
        'product_code;name;image_paths;product_uuid',
        "001;İlk ürün;{$incoming};{$uuid}",
        '002;Dış yol;../secret.png;',
        '001;Yinelenen ürün;;',
        '004;Bozuk görsel;incoming/corrupt.png;',
        '003;Son ürün;;',
    ]));

    $screen = Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')
        ->assertSeeHtml('wire:submit="startImport"')
        ->fillForm(['source' => 'folder', 'file' => ['urunler.csv']], 'importForm')->call('startImport')
        ->assertHasNoErrors()->assertSee('Kuyrukta');
    $transfer = ProductTransfer::query()->sole();
    $this->assertDatabaseHas('jobs', ['queue' => 'product-transfers']);
    Storage::disk('local')->put('import/urunler.csv', 'subsequent changes do not affect the snapshot');

    runProductTransfer($transfer);

    expect(DB::table('failed_jobs')->value('exception'))->toBeNull();
    expect($transfer->fresh()->status)->toBe('failed')
        ->and($transfer->fresh()->failure_message)->toContain('Bazı satırlar aktarılamadı');
    expect($transfer->fresh()->row_errors)->toHaveCount(3);
    $product = Product::query()->where('product_code', '001')->sole();
    expect($product->name)->toBe('İlk ürün')
        ->and($product->getMedia('gallery'))->toHaveCount(1)
        ->and($product->created_by)->toBe(auth()->id());
    $images->assertExists($incoming);
    expect($transfer->fresh()->progress())->toBe(99)
        ->and($transfer->fresh()->processed_rows)->toBe(5)
        ->and(array_column($transfer->fresh()->row_errors, 'row'))->toBe([3, 4, 5]);
    $this->assertDatabaseMissing('products', ['product_code' => '002']);
    $this->assertDatabaseMissing('products', ['product_code' => '004']);
    $this->assertDatabaseHas('products', ['product_code' => '003']);
    Storage::disk('local')->assertExists($transfer->path);
    $screen->call('$refresh')->assertSee('Başarısız')->assertSee('Kaldığı yerden sürdür')->assertSee('Satır 3')->assertSee('Satır 4')->assertSee('Satır 5');
});

test('uploads a spreadsheet through the import tab', function () {
    $file = UploadedFile::fake()->createWithContent('urunler.csv', "product_code,name\n007,Yüklenen ürün\n");
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')
        ->fillForm(['source' => 'upload', 'upload' => [$file]], 'importForm')->call('startImport')
        ->assertHasNoErrors()->assertSee('Kuyrukta');

    $transfer = ProductTransfer::query()->sole();
    Storage::disk('local')->assertExists('import/'.$transfer->filename);
    runProductTransfer($transfer);
    $this->assertDatabaseHas('products', ['product_code' => '007', 'name' => 'Yüklenen ürün']);
});

test('boş SEO bayrakları yeni ürünün varsayılanlarını ve mevcut ürünün seçimlerini korur', function () {
    $existing = Product::factory()->create(['product_code' => 'SEO-OLD', 'use_title_suffix' => false, 'custom_social' => true]);
    Storage::disk('local')->put('import/seo-defaults.csv', "product_code,name,use_title_suffix,custom_social\nSEO-NEW,Yeni ürün,,\nSEO-OLD,Güncellenen ürün,,\n");
    $transfer = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'seo-defaults.csv');

    runProductTransfer($transfer);

    $created = Product::where('product_code', 'SEO-NEW')->sole();
    expect($transfer->fresh()->row_errors ?? [])->toBe([]);
    expect($created->use_title_suffix)->toBeTrue()->and($created->custom_social)->toBeFalse();
    expect($existing->fresh()->name)->toBe('Güncellenen ürün')
        ->and($existing->fresh()->use_title_suffix)->toBeFalse()
        ->and($existing->fresh()->custom_social)->toBeTrue();
});

test('transfer errors use Filament pagination', function () {
    ProductTransfer::factory()->create([
        'direction' => 'import',
        'status' => 'completed',
        'row_errors' => array_map(fn (int $row): array => ['row' => $row, 'message' => "Hata mesajı {$row}."], range(2, 27)),
    ]);

    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')
        ->assertSeeHtml('class="fi-pagination')
        ->assertSee('Hata mesajı 2.')->assertDontSee('Hata mesajı 27.')
        ->call('gotoPage', 2, 'transferErrors')
        ->assertSee('Hata mesajı 27.')->assertDontSee('Hata mesajı 2.');
});

test('exports and reimports product codes and image references without duplicating product media', function (string $format) {
    $product = Product::factory()->create(['product_code' => '00017', 'name' => '=1+2']);
    $media = $product->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('gallery');

    Livewire::test(ManageDataFiles::class)->set('activeTab', 'export')
        ->assertSeeHtml('wire:submit="startExport"')
        ->fillForm(['format' => $format, 'limit' => 1, 'after_product_id' => 0], 'exportForm')->call('startExport')
        ->assertHasNoErrors()->assertSee('Kuyrukta');
    $export = ProductTransfer::query()->sole();
    runProductTransfer($export);
    $export->refresh();
    expect($export->status)->toBe('completed')->and($export->last_product_id)->toBe($product->id);

    $disk = Storage::disk('local');
    $path = $disk->path($export->path);
    if ($format === 'xlsx') {
        $workbook = IOFactory::load($path);
        $sheet = $workbook->getActiveSheet();
        expect($sheet->getCell('A3')->getValue())->toBe('00017')
            ->and($sheet->getCell('B3')->getDataType())->toBe('s')
            ->and($sheet->getCell('I3')->getValue())->toBe($media->getPathRelativeToRoot());
        $workbook->disconnectWorksheets();
    } else {
        expect($disk->get($export->path))->toContain("'=1+2", $media->getPathRelativeToRoot());
    }

    $url = route('admin.data-files.export', $export->filename);
    $this->get($url)->assertOk()->assertDownload($export->filename);

    $disk->copy($export->path, 'import/urunler.'.$format);
    $product->update(['name' => 'Aktarımdan önce']);
    $import = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'urunler.'.$format);
    runProductTransfer($import);
    expect($import->fresh()->row_errors)->toBe([])
        ->and($product->fresh()->name)->toBe('=1+2')
        ->and($product->fresh()->getMedia('gallery'))->toHaveCount(1);

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
})->with(['xlsx', 'csv']);

test('refuses rows above the import safety limit before writing products', function () {
    $transfer = ProductTransfer::factory()->create(['direction' => 'import']);
    $importer = new ProductSpreadsheetImport($transfer, staging: true);
    $importer->consumeRow(['product_code', 'name'], 1);

    expect(fn () => $importer->consumeRow(['B', 'Ürün'], 50002))
        ->toThrow(DomainException::class, 'en fazla 50.000 ürün satırı');
    $this->assertDatabaseCount('products', 0);
});

test('imports and exports 5000 rows', function () {
    $rows = collect(range(1, 5000))->map(fn (int $index): string => "B-{$index},Ürün {$index}\n")->implode('');
    $disk = Storage::disk('local');
    $service = app(ProductTransferService::class);
    $disk->put('import/buyuk.csv', "product_code,name\n".$rows);
    $valid = $service->queueImport(auth()->user(), null, 'buyuk.csv');
    runProductTransfer($valid);

    expect(DB::table('failed_jobs')->value('exception'))->toBeNull();
    expect($valid->fresh()->failure_message)->toBeNull();
    expect($valid->fresh()->status)->toBe('completed');
    expect($valid->fresh()->progress())->toBe(100)->and($valid->fresh()->processed_rows)->toBe(5000);
    $this->assertDatabaseCount('products', 5000);

    $export = $service->queueExport(auth()->user(), 'xlsx', 5000, 0);
    runProductTransfer($export);
    expect($export->fresh()->status)->toBe('completed')->and($export->fresh()->processed_rows)->toBe(5000);
    $disk->assertExists($export->path);
})->skip(fn (): bool => getenv('RUN_CATALOG_CAPACITY_TESTS') !== '1', 'Katalog kapasite testi için RUN_CATALOG_CAPACITY_TESTS=1 gerekir.')->group('catalog-capacity');

function runProductTransfer(ProductTransfer $transfer): void
{
    expect($transfer->fresh()->status)->toBe('pending');
    expect(Artisan::call('queue:work', [
        'connection' => 'product-transfers',
        '--queue' => 'product-transfers,product-media',
        '--stop-when-empty' => true, '--memory' => 512,
        '--sleep' => 0,
    ]))->toBe(0);
}
