<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductSpreadsheetExport;
use App\Services\ProductSpreadsheetFormat;
use App\Services\ProductTransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('product_images');
    config(['media-library.image_generators' => []]);
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
});

function runIntegrityTransfer(ProductTransfer $transfer): ProductTransfer
{
    expect(Artisan::call('queue:work', [
        'connection' => 'product-transfers', '--queue' => 'product-transfers,product-media',
        '--stop-when-empty' => true, '--memory' => 512, '--sleep' => 0,
    ]))->toBe(0);

    return $transfer->refresh();
}

function exportIntegrityProduct(Product $product, string $format): ProductTransfer
{
    $transfer = app(ProductTransferService::class)->queueExport(auth()->user(), $format, 1, $product->id - 1);
    runIntegrityTransfer($transfer);
    expect($transfer->status)->toBe('completed');

    return $transfer;
}

function importIntegrityExport(ProductTransfer $export): ProductTransfer
{
    $filename = 'integrity.'.$export->format;
    Storage::disk('local')->copy($export->path, 'import/'.$filename);

    return runIntegrityTransfer(app(ProductTransferService::class)->queueImport(auth()->user(), null, $filename));
}

test('uzun açıklama hücre sınırlarında kayıpsız gidip gelir', function (string $format, int $length) {
    $text = str_repeat('A', $length);
    $product = Product::factory()->create(['description' => $text]);
    $export = exportIntegrityProduct($product, $format);
    if ($format === 'xlsx' && $length <= 32767) {
        $book = IOFactory::load(Storage::disk('local')->path($export->path));
        $sheet = $book->getActiveSheet();
        $headings = $sheet->rangeToArray('A2:'.$sheet->getHighestColumn().'2')[0];
        expect($headings)->not->toContain('short_description');
        $column = Coordinate::stringFromColumnIndex(array_search('description', $headings, true) + 1);
        expect($sheet->getCell($column.'3')->getValue())->toBe($text);
        $book->disconnectWorksheets();
    }
    DB::table('products')->where('id', $product->id)->update(['description' => 'Değişti']);

    $import = importIntegrityExport($export);

    expect($import->status)->toBe('completed')->and($import->row_errors)->toBe([])
        ->and($product->fresh()->description)->toBe($text);
})->with(['csv', 'xlsx'])->with([32766, 32767, 32768, 100000]);

test('Unicode satır sonları boşluklar null ve sıfır kayıpsız korunur', function (string $format) {
    $product = Product::factory()->create([
        'product_code' => null, 'description' => " \tİstanbul, \"ölçü\" 😀\r\nCR\rLF\nson  ",
        'meta_title' => null, 'meta_description' => '', 'og_title' => '0',
        'og_description' => str_repeat('😀ş', 9000), 'og_image_alt' => '  Çığ, öşü  ',
        'is_indexable' => null, 'is_followable' => 0, 'specifications' => null, 'focus_keyword' => " \0\v&<ö> ",
        'canonical_url' => 'https://example.test/'.str_repeat('a', 2027),
    ]);
    $fields = ['product_code', 'description', 'meta_title', 'meta_description', 'og_title', 'og_description', 'og_image_alt', 'is_indexable', 'is_followable', 'specifications', 'focus_keyword', 'canonical_url'];
    $expected = $product->fresh()->only($fields);
    $export = exportIntegrityProduct($product, $format);
    DB::table('products')->where('id', $product->id)->update([
        'description' => 'Değişti', 'meta_title' => 'Değişti',
        'meta_description' => 'Değişti', 'og_title' => 'Değişti', 'og_description' => 'Değişti',
        'og_image_alt' => 'Değişti', 'is_indexable' => 1, 'is_followable' => 1, 'specifications' => '[]',
    ]);

    $import = importIntegrityExport($export);

    expect($import->status)->toBe('completed')->and($import->row_errors)->toBe([])
        ->and($product->fresh()->only($fields))->toBe($expected);
})->with(['csv', 'xlsx']);

test('silinmiş kategorideki ürün aktarımda mevcut ilişkisini korur', function (string $format) {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);
    $category->delete();
    $export = exportIntegrityProduct($product, $format);
    $import = importIntegrityExport($export);

    expect($import->row_errors)->toBe([])->and($product->fresh()->category_id)->toBe($category->id)
        ->and($category->fresh()->trashed())->toBeTrue();
})->with(['csv', 'xlsx']);

test('kodsuz ürün UUID tekrarı sonraki kuyruk parçasında da reddedilir', function () {
    $product = Product::factory()->create(['product_code' => null]);
    $stream = fopen('php://temp', 'w+');
    fputcsv($stream, ['product_uuid', 'name', 'product_code'], escape: '');
    fputcsv($stream, [$product->uuid, 'İlk kayıt', ''], escape: '');
    foreach (range(1, 24) as $index) {
        fputcsv($stream, ['', "Ürün {$index}", "UUID-{$index}"], escape: '');
    }
    fputcsv($stream, [$product->uuid, 'Yinelenen kayıt', ''], escape: '');
    rewind($stream);
    Storage::disk('local')->put('import/duplicate.csv', stream_get_contents($stream));
    fclose($stream);
    $import = runIntegrityTransfer(app(ProductTransferService::class)->queueImport(auth()->user(), null, 'duplicate.csv'));

    expect($import->status)->toBe('failed')->and($import->row_errors)->toHaveCount(1)->and($import->row_errors[0]['row'])->toBe(27)
        ->and($product->fresh()->name)->toBe('İlk kayıt');
    $this->assertDatabaseCount('products', 25);
});

test('10 MB sınırını aşan CSV dışa aktarma kayıpsız daha küçük dosyalara bölünür ve kaynak ürünler korunur', function () {
    Product::factory()->count(110)->create(['description' => str_repeat('A', 100000)]);
    $export = app(ProductTransferService::class)->queueExport(auth()->user(), 'csv', 110, 0);
    memory_reset_peak_usage();
    $baseline = memory_get_usage();
    runIntegrityTransfer($export);

    expect($export->status)->toBe('completed');
    expect(memory_get_peak_usage() - $baseline)->toBeLessThan(64 * 1024 * 1024);
    $parts = app(ProductTransferService::class)->exportParts($export);
    expect(array_column($parts, 'rows'))->toBe([55, 55]);
    foreach ($parts as $part) {
        expect($part['bytes'])->toBeLessThanOrEqual(10 * 1024 * 1024);
    }
    Storage::disk('local')->assertExists($export->path);
    expect(Storage::disk('local')->allFiles('export/.processing'))->toBe([]);
    $this->assertDatabaseCount('products', 110);
});

test('açılmış Excel boyutu 100 MB sınırını aşınca hiçbir ürün yazılmaz', function () {
    $disk = Storage::disk('local');
    $disk->makeDirectory('import');
    $payload = $disk->path('expanded.xml');
    $stream = fopen($payload, 'wb');
    $block = str_repeat('A', 1024 * 1024);
    foreach (range(1, 101) as $index) {
        fwrite($stream, $block);
    }
    fclose($stream);
    $zip = new ZipArchive;
    $zip->open($disk->path('import/expanded.xlsx'), ZipArchive::CREATE);
    $zip->addFile($payload, 'xl/worksheets/sheet1.xml');
    $zip->close();
    $transfer = runIntegrityTransfer(app(ProductTransferService::class)->queueImport(auth()->user(), null, 'expanded.xlsx'));

    expect($transfer->status)->toBe('failed')->and($transfer->failure_message)->toContain('100 MB');
    $this->assertDatabaseCount('products', 0);
});

test('parçalı alan bellek bütçesini aşarsa kontrollü hata verir', function () {
    $previousLimit = ini_get('memory_limit');
    ini_set('memory_limit', (string) (memory_get_usage(true) + 32 * 1024 * 1024));
    $bytes = 20 * 1024 * 1024;
    $record = [
        'description' => ProductSpreadsheetFormat::ENCODED,
        ProductSpreadsheetFormat::NULLS => '[]',
        ProductSpreadsheetFormat::ENCODING => json_encode(['description' => [
            'parts' => (int) ceil(4 * ceil($bytes / 3) / ProductSpreadsheetFormat::CHUNK_SIZE),
            'bytes' => $bytes, 'sha256' => str_repeat('a', 64),
        ]], JSON_THROW_ON_ERROR),
    ];
    try {
        expect(fn () => ProductSpreadsheetFormat::decode($record, true))
            ->toThrow(DomainException::class, 'bellek bütçesini');
    } finally {
        ini_set('memory_limit', $previousLimit);
    }
});

test('büyük Unicode açıklaması baytları değişmeden geri yüklenir', function (string $format) {
    $text = str_repeat('😀ş', 25000);
    $product = Product::factory()->create(['description' => $text]);
    $export = exportIntegrityProduct($product, $format);
    $product->update(['description' => 'Değişti']);
    $import = importIntegrityExport($export);

    expect($import->row_errors)->toBe([])->and($product->fresh()->description)->toBe($text);
})->with(['csv', 'xlsx']);

test('büyük özellik JSON ve medya kimlikleri aynı kalır', function (string $format) {
    $specifications = array_map(fn (int $index): array => ['name' => "Özellik {$index}", 'value' => str_repeat('ş', 500)], range(1, 100));
    $product = Product::factory()->create(['specifications' => $specifications]);
    $media = $product->addMedia(UploadedFile::fake()->image('asıl.png'))->withCustomProperties(['alt' => '  Türkçe, "alt" 😀  '])->toMediaCollection('gallery');
    $uuid = $product->uuid;
    $export = exportIntegrityProduct($product, $format);
    DB::table('products')->where('id', $product->id)->update(['specifications' => '[]']);

    $import = importIntegrityExport($export);

    expect($import->row_errors)->toBe([])->and($product->fresh()->specifications)->toBe($specifications)
        ->and($product->fresh()->uuid)->toBe($uuid)
        ->and($product->fresh()->getFirstMedia('gallery')->uuid)->toBe($media->uuid)
        ->and($media->fresh()->getCustomProperty('alt'))->toBe('  Türkçe, "alt" 😀  ');
    Storage::disk('product_images')->assertExists($media->getPathRelativeToRoot());
    $this->assertDatabaseCount('media', 1);
})->with(['csv', 'xlsx']);

test('eski CSV uzun alanları native okuyucuyla tam alır', function () {
    $disk = Storage::disk('local');
    $disk->makeDirectory('import');
    $stream = fopen($disk->path('import/legacy.csv'), 'wb');
    $text = '  '.str_repeat('Çığ, "deneme" 😀 ', 2000)."\r\nson  ";
    fputcsv($stream, ['product_code', 'name', 'meta_description'], ';', '"', '');
    fputcsv($stream, ['00042', 'Eski CSV', $text], ';', '"', '');
    fclose($stream);
    $transfer = runIntegrityTransfer(app(ProductTransferService::class)->queueImport(auth()->user(), null, 'legacy.csv'));

    expect($transfer->row_errors)->toBe([])->and(Product::sole()->meta_description)->toBe($text);
});

test('eski tek başlıklı XLSX dosyaları ve sıfırlı ürün kodları desteklenir', function () {
    Storage::disk('local')->makeDirectory('import');
    $book = new Spreadsheet;
    $book->setValueBinder(new StringValueBinder);
    $book->getActiveSheet()->fromArray([
        ['product_code', 'name', 'description'],
        ['00042', 'Eski Excel', '  Kablo açıklaması  '],
    ]);
    (new Xlsx($book))->save(Storage::disk('local')->path('import/legacy.xlsx'));
    $book->disconnectWorksheets();
    $transfer = runIntegrityTransfer(app(ProductTransferService::class)->queueImport(auth()->user(), null, 'legacy.xlsx'));

    expect($transfer->row_errors)->toBe([])->and(Product::sole()->product_code)->toBe('00042')
        ->and(Product::sole()->description)->toBe('  Kablo açıklaması  ');
});

test('bozuk Excel parçaları ürüne yazılmaz', function (string $damage) {
    $product = Product::factory()->create(['description' => str_repeat('A', 30000).str_repeat('B', 30000)]);
    $export = exportIntegrityProduct($product, 'xlsx');
    $path = Storage::disk('local')->path($export->path);
    $book = IOFactory::load($path);
    $sheet = $book->getActiveSheet();
    $headings = $sheet->rangeToArray('A2:'.$sheet->getHighestDataColumn().'2')[0];
    $first = Coordinate::stringFromColumnIndex(array_search(ProductSpreadsheetFormat::chunkColumn('description', 1), $headings, true) + 1);
    $second = Coordinate::stringFromColumnIndex(array_search(ProductSpreadsheetFormat::chunkColumn('description', 2), $headings, true) + 1);
    if ($damage === 'missing') {
        $sheet->setCellValue($first.'3', null);
    } elseif ($damage === 'swapped') {
        $value = $sheet->getCell($first.'3')->getValue();
        $sheet->setCellValue($first.'3', $sheet->getCell($second.'3')->getValue());
        $sheet->setCellValue($second.'3', $value);
    } elseif ($damage === 'encoding') {
        $sheet->setCellValue($first.'3', '#');
    } elseif ($damage === 'headers') {
        $value = $sheet->getCell($first.'2')->getValue();
        $sheet->setCellValue($first.'2', $sheet->getCell($second.'2')->getValue());
        $sheet->setCellValue($second.'2', $value);
    } elseif ($damage === 'version') {
        $sheet->setCellValue('B1', '99');
    } else {
        $column = Coordinate::stringFromColumnIndex(array_search(ProductSpreadsheetFormat::ENCODING, $headings, true) + 1);
        $sheet->setCellValue($column.'3', '{}');
    }
    (new Xlsx($book))->save($path);
    $book->disconnectWorksheets();
    $product->update(['name' => 'Korunacak']);
    $import = importIntegrityExport($export);

    expect($product->fresh()->name)->toBe('Korunacak');
    if (in_array($damage, ['headers', 'version'], true)) {
        expect($import->status)->toBe('failed');
    } else {
        expect($import->row_errors)->toHaveCount(1);
    }
})->with(['missing', 'swapped', 'encoding', 'headers', 'metadata', 'version']);

test('CSV formül kaçışları gerçek metni değiştirmez', function (string $format) {
    $product = Product::factory()->create(['name' => "'=1+2", 'meta_title' => '  =TOPLA(1,2)', 'og_title' => "'gerçek metin", 'og_description' => ProductSpreadsheetFormat::ENCODED]);
    $export = exportIntegrityProduct($product, $format);
    $product->update(['name' => 'Değişti']);
    $import = importIntegrityExport($export);

    expect($import->row_errors)->toBe([])->and($product->fresh()->name)->toBe("'=1+2")
        ->and($product->fresh()->meta_title)->toBe('  =TOPLA(1,2)')
        ->and($product->fresh()->og_title)->toBe("'gerçek metin")
        ->and($product->fresh()->og_description)->toBe(ProductSpreadsheetFormat::ENCODED);
})->with(['csv', 'xlsx']);

test('dışa aktarılan boş SEO hücresine yazılan yeni değer içe alınır', function (string $format) {
    $product = Product::factory()->create(['meta_title' => null]);
    $export = exportIntegrityProduct($product, $format);
    $path = Storage::disk('local')->path($export->path);
    $index = array_search('meta_title', ProductSpreadsheetExport::HEADINGS, true);
    if ($format === 'xlsx') {
        $book = IOFactory::load($path);
        $book->getActiveSheet()->setCellValue(Coordinate::stringFromColumnIndex($index + 1).'3', 'Yeni SEO başlığı');
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();
    } else {
        $stream = fopen($path, 'rb');
        $rows = [];
        while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);
        $rows[2][$index] = 'Yeni SEO başlığı';
        $stream = fopen($path, 'wb');
        foreach ($rows as $row) {
            fputcsv($stream, $row, ',', '"', '');
        }
        fclose($stream);
    }
    $import = importIntegrityExport($export);

    expect($import->row_errors)->toBe([])->and($product->fresh()->meta_title)->toBe('Yeni SEO başlığı');
})->with(['csv', 'xlsx']);
