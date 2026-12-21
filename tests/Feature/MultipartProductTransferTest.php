<?php

use App\Filament\Pages\ManageDataFiles;
use App\Jobs\ProcessProductTransfer;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\Role;
use App\Models\User;
use App\Services\DataFileBrowser;
use App\Services\ProductExportPipeline;
use App\Services\ProductImportPreparation;
use App\Services\ProductTransferService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('product_images');
    config(['media-library.image_generators' => []]);
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('1001 ürün sabit UUID listesiyle iki dosyaya bölünür ve kesinti sonrası ilk parça korunur', function (string $format) {
    Product::factory()->count(1000)->create();
    $product = Product::factory()->create(['product_code' => '000-LAST', 'meta_title' => 'Son ürün SEO', 'description' => '<p>Türkçe açıklama 🌿</p>']);
    $media = $product->addMedia(UploadedFile::fake()->image('cover.png'))->withCustomProperties(['alt' => 'Son ürün görseli'])->toMediaCollection('gallery');
    $uuid = $product->uuid;
    $mediaUuid = $media->uuid;
    $checksum = hash_file('sha256', $media->getPath());
    $service = app(ProductTransferService::class);
    $export = $service->queueExport(auth()->user(), $format);
    Product::factory()->create(['product_code' => 'LATER']);

    workMultipartTransfers(once: true);
    expect($export->fresh()->status)->toBe('running');
    expect($export->fresh()->processed_rows)->toBe(1000);
    $part = app(ProductExportPipeline::class)->parts($export)[0];
    $partPath = 'export/.processing/transfer-'.$export->id.'/'.$part['filename'];
    $partHash = hash_file('sha256', Storage::disk('local')->path($partPath));
    $this->get(route('admin.data-files.export', $part['filename']))->assertNotFound();
    DB::table('jobs')->delete();

    Livewire::test(ManageDataFiles::class)->set('activeTab', 'export')->call('resumeExport', $export->id)->assertHasNoErrors();
    workMultipartTransfers();
    $export->refresh();
    $parts = $service->exportParts($export);
    expect($export->status)->toBe('completed');
    expect($export->processed_rows)->toBe(1001);
    expect(array_column($parts, 'rows'))->toBe([1000, 1]);
    expect($parts[0]['filename'])->toEndWith('_001.'.$format);
    expect($parts[1]['filename'])->toEndWith('_002.'.$format);
    expect(hash_file('sha256', Storage::disk('local')->path('export/'.$parts[0]['filename'])))->toBe($partHash);

    $zip = new ZipArchive;
    expect($zip->open(Storage::disk('local')->path($export->path), ZipArchive::CHECKCONS))->toBeTrue();
    expect($zip->numFiles)->toBe(3);
    $manifest = json_decode($zip->getFromName('manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    expect($manifest['parts'])->toEqual($parts);
    $zip->close();
    $this->get(route('admin.data-files.export', $export->filename))->assertOk()->assertDownload($export->filename);
    $this->get(route('admin.data-files.export', $parts[1]['filename']))->assertOk()->assertDownload($parts[1]['filename']);
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'export')->assertSee('Tüm parçaları ZIP olarak indir')->assertSee($parts[1]['filename']);

    if ($format === 'xlsx') {
        $book = IOFactory::load(Storage::disk('local')->path('export/'.$parts[1]['filename']));
        $sheet = $book->getActiveSheet();
        expect($sheet->getHighestDataRow())->toBe(3);
        $headings = $sheet->rangeToArray('A2:'.$sheet->getHighestColumn().'2')[0];
        $values = array_combine($headings, $sheet->rangeToArray('A3:'.$sheet->getHighestColumn().'3')[0]);
        expect($values['product_uuid'])->toBe($uuid);
        $book->disconnectWorksheets();
    }
    Storage::disk('local')->copy('export/'.$parts[1]['filename'], 'import/last.'.$format);
    $product->update(['meta_title' => 'Değiştirilen SEO']);
    $import = $service->queueImport(auth()->user(), null, 'last.'.$format);
    workMultipartTransfers();
    expect($import->fresh()->status)->toBe('completed');
    expect($import->fresh()->row_errors)->toBe([]);
    expect($product->fresh()->uuid)->toBe($uuid);
    expect($product->fresh()->meta_title)->toBe('Son ürün SEO');
    expect($product->fresh()->getFirstMedia('gallery')->uuid)->toBe($mediaUuid);
    expect($product->fresh()->getFirstMedia('gallery')->getCustomProperty('alt'))->toBe('Son ürün görseli');
    expect(hash_file('sha256', $media->getPath()))->toBe($checksum);
    $this->assertDatabaseCount('products', 1002);

    $this->actingAs(User::factory()->create())->get(route('admin.data-files.export', $parts[0]['filename']))->assertForbidden();
    $this->actingAs(User::findOrFail($export->user_id));
    Storage::disk('local')->put($export->path, str_repeat('x', Storage::disk('local')->size($export->path)));
    $this->get(route('admin.data-files.export', $export->filename))->assertNotFound();
})->with(['csv', 'xlsx']);

test('dosya hazırlığı ürün yazmadan kontrol noktası bırakır ve çok satırlı alanı kesintide korur', function (string $format) {
    $disk = Storage::disk('local');
    $stream = fopen('php://temp', 'w+');
    fputcsv($stream, ['product_code', 'name', 'description'], escape: '');
    for ($index = 1; $index <= 205; $index++) {
        fputcsv($stream, ['PREP-'.$index, 'Ürün '.$index, "<p>Türkçe {$index}\nİkinci satır 🌿</p>"], escape: '');
    }
    rewind($stream);
    $disk->put('import/preparation.csv', stream_get_contents($stream));
    fclose($stream);
    if ($format === 'xlsx') {
        $book = IOFactory::createReader('Csv')->load($disk->path('import/preparation.csv'));
        IOFactory::createWriter($book, 'Xlsx')->save($disk->path('import/preparation.xlsx'));
        $book->disconnectWorksheets();
    }
    $transfer = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'preparation.'.$format);

    workMultipartTransfers(once: true);
    expect($transfer->fresh()->prepared_at)->toBeNull();
    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('product_transfer_rows', 200);
    DB::table('jobs')->delete();
    $disk->put('import/preparation.'.$format, 'sonradan değiştirilen kaynak');
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')->call('resumeImport', $transfer->id)->assertHasNoErrors();
    workMultipartTransfers(once: true);
    expect($transfer->fresh()->processed_rows)->toBe(25);
    expect($transfer->fresh()->total_rows)->toBe(205);
    workMultipartTransfers();

    expect($transfer->fresh()->status)->toBe('completed');
    $this->assertDatabaseCount('products', 205);
    expect(Product::where('product_code', 'PREP-200')->sole()->description)->toBe("<p>Türkçe 200\nİkinci satır 🌿</p>");
})->with(['csv', 'xlsx']);

test('5001 satırlık dosya hazırlığı eski sınırı aşar ve hiçbir ürün oluşturmaz', function () {
    Storage::disk('local')->put('import/above-old-limit.csv', "product_code,name\n".str_repeat("CHECK,Kontrol\n", 5001));
    $transfer = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'above-old-limit.csv');
    $preparation = app(ProductImportPreparation::class);
    for ($chunk = 0; $chunk < 26; $chunk++) {
        $preparation->advance($transfer->refresh());
    }

    expect($transfer->fresh()->total_rows)->toBe(5001);
    expect($transfer->fresh()->prepared_at)->not->toBeNull();
    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('product_transfer_rows', 5001);
});

test('değişen ürün kimliği ve bozuk parça tamamlanmış aktarım olarak yayımlanmaz', function () {
    $product = Product::factory()->create();
    $service = app(ProductTransferService::class);
    $export = $service->queueExport(auth()->user(), 'csv');
    $product->delete();
    workMultipartTransfers();

    expect($export->fresh()->status)->toBe('failed');
    expect($export->fresh()->failure_message)->toContain('UUID');
    $disk = Storage::disk('local');
    $disk->assertMissing($export->path);
    $this->get(route('admin.data-files.export', $export->filename))->assertNotFound();
    $product->restore();
    $completed = $service->queueExport(auth()->user(), 'csv');
    workMultipartTransfers();
    $disk->put($completed->path, str_repeat('x', $disk->size($completed->path)));
    $this->get(route('admin.data-files.export', $completed->filename))->assertNotFound();
});

test('aktarım servisi birden fazla klasör dosyasını kuyruğa alır ve geçersiz seçimde kısmi iş bırakmaz', function () {
    Storage::disk('local')->put('import/first.csv', "product_code,name\nBATCH-1,Birinci\n");
    Storage::disk('local')->put('import/second.csv', "product_code,name\nBATCH-2,İkinci\n");
    app(ProductTransferService::class)->queueImports(auth()->user(), filenames: ['first.csv', 'second.csv']);
    $this->assertDatabaseCount('product_transfers', 2);
    workMultipartTransfers();
    $this->assertDatabaseHas('products', ['product_code' => 'BATCH-1']);
    $this->assertDatabaseHas('products', ['product_code' => 'BATCH-2']);
    $filesBefore = Storage::disk('local')->allFiles('import/.processing');
    expect(fn () => app(ProductTransferService::class)->queueImports(auth()->user(), filenames: ['first.csv', '../missing.csv']))
        ->toThrow(ValidationException::class);
    $this->assertDatabaseCount('product_transfers', 2);
    $this->assertDatabaseCount('jobs', 0);
    expect(Storage::disk('local')->allFiles('import/.processing'))->toBe($filesBefore);
});

test('yayın ile tamamlanma arasındaki kesintide bozuk çalışma parçası başarı olarak gösterilmez', function () {
    Product::factory()->create();
    $service = app(ProductTransferService::class);
    $transfer = $service->queueExport(auth()->user(), 'csv');
    expect(app(ProductExportPipeline::class)->advance($transfer))->toBeTrue();
    $part = $service->exportParts($transfer)[0];
    Storage::disk('local')->put('export/.processing/transfer-'.$transfer->id.'/'.$part['filename'], 'bozuk çalışma dosyası');

    workMultipartTransfers();

    expect($transfer->fresh()->status)->toBe('failed');
    expect($transfer->fresh()->failure_message)->toContain('bütünlük');
    $this->get(route('admin.data-files.export', $transfer->filename))->assertNotFound();
});

test('önceki sürümden kalan bekleyen export yeni parça biçiminde güvenle tamamlanır', function () {
    Product::factory()->create();
    $transfer = ProductTransfer::factory()->create([
        'user_id' => auth()->id(), 'direction' => 'export', 'format' => 'csv', 'filename' => 'legacy.csv', 'path' => 'export/legacy.csv',
    ]);
    app()->call([new ProcessProductTransfer($transfer->id), 'handle']);

    expect($transfer->fresh()->status)->toBe('completed');
    expect($transfer->fresh()->filename)->toBe('legacy_001.csv');
    $this->get(route('admin.data-files.export', 'legacy_001.csv'))->assertOk()->assertDownload('legacy_001.csv');
});

test('dosya listesi aktarım başına sorgu üretmeden önceki çıktıları listeler', function () {
    foreach (range(1, 4) as $index) {
        $filename = 'previous-'.$index.'.csv';
        ProductTransfer::factory()->create(['direction' => 'export', 'status' => 'completed', 'format' => 'csv', 'filename' => $filename, 'path' => 'export/'.$filename]);
        Storage::disk('local')->put('export/'.$filename, 'önceki çıktı');
    }
    $browser = app(DataFileBrowser::class);
    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $files = $browser->records('export');
        $queryCount = count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }

    expect($files)->toHaveCount(4);
    expect(array_column($files, 'downloadable'))->toBe([true, true, true, true]);
    expect($queryCount)->toBeLessThanOrEqual(2);
});

test('sıfır ürün kodu sonraki kuyruk parçasında yinelenince mevcut ürünün üstüne yazılmaz', function () {
    $rows = "product_code,name\n0,İlk ürün\n";
    foreach (range(1, 24) as $index) {
        $rows .= "ZERO-{$index},Diğer {$index}\n";
    }
    Storage::disk('local')->put('import/zero.csv', $rows."0,Yinelenen ürün\n");
    $transfer = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'zero.csv');

    workMultipartTransfers();

    expect($transfer->fresh()->row_errors)->toHaveCount(1);
    expect($transfer->fresh()->row_errors[0]['row'])->toBe(27);
    expect(Product::where('product_code', '0')->sole()->name)->toBe('İlk ürün');
    $this->assertDatabaseCount('products', 25);
});

function workMultipartTransfers(bool $once = false): void
{
    $options = ['connection' => 'product-transfers', '--queue' => 'product-transfers,product-media', '--sleep' => 0, '--memory' => 512];
    $options[$once ? '--once' : '--stop-when-empty'] = true;
    expect(Artisan::call('queue:work', $options))->toBe(0);
}
