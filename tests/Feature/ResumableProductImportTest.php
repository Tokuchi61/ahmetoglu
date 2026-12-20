<?php

use App\Filament\Pages\ManageDataFiles;
use App\Jobs\ProcessProductMedia;
use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\Role;
use App\Models\User;
use App\Services\DataBackupService;
use App\Services\ProductImportPipeline;
use App\Services\ProductTransferService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('aktarım çalışma dosyası sadece tamamlanma işlemi commit edilince silinir', function () {
    $transfer = ProductTransfer::factory()->create([
        'direction' => 'import', 'status' => 'running', 'prepared_at' => now(),
        'path' => 'import/.processing/commit-test.csv',
    ]);
    $disk = Storage::disk('local');
    $disk->put($transfer->path, 'çalışma kopyası');
    $pipeline = app(ProductImportPipeline::class);

    DB::beginTransaction();
    try {
        $pipeline->finish($transfer->id);
        $disk->assertExists($transfer->path);
    } finally {
        DB::rollBack();
    }

    expect($transfer->fresh()->status)->toBe('running');
    $disk->assertExists($transfer->path);
    $pipeline->finish($transfer->id);
    expect($transfer->fresh()->status)->toBe('completed');
    $disk->assertMissing($transfer->path);
});

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('product_images');
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->actingAs($user);
});

test('a lost queue resumes after the committed 25 row checkpoint without recreating products', function () {
    $rows = "product_code,name\n";
    for ($index = 1; $index <= 80; $index++) {
        $rows .= "RES-{$index},Ürün {$index}\n";
    }
    $rows .= "RES-1,Yinelenen satır\n";
    Storage::disk('local')->put('import/resume.csv', $rows);
    $transfer = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'resume.csv');
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--once' => true]);
    expect($transfer->fresh()->processed_rows)->toBe(25);
    expect($transfer->fresh()->status)->toBe('running');
    $uuid = Product::where('product_code', 'RES-1')->sole()->uuid;
    DB::table('jobs')->delete();
    Storage::disk('local')->put('import/resume.csv', 'changed original');

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')->call('resumeImport', $transfer->id)->assertHasNoErrors();
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--memory' => 512, '--sleep' => 0]);

    expect($transfer->fresh()->status)->toBe('failed');
    expect($transfer->fresh()->processed_rows)->toBe(81);
    expect($transfer->fresh()->row_errors)->toHaveCount(1);
    expect($transfer->fresh()->row_errors[0]['row'])->toBe(82);
    expect(Product::where('product_code', 'RES-1')->sole()->uuid)->toBe($uuid);
    $this->assertDatabaseCount('products', 80);
    Storage::disk('local')->assertExists($transfer->path);
});

test('eksik kategori oluşturulduğunda eski hata kaydından yalnızca reddedilen satır tekrar işlenir', function () {
    Storage::disk('local')->put('import/categories.csv', "product_code,name,category_slug\nRES-1,İlk ürün,\nRES-2,İkinci ürün,yeni-kategori\n");
    $transfer = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'categories.csv');
    $worker = ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--sleep' => 0];
    Artisan::call('queue:work', $worker);
    expect($transfer->fresh()->status)->toBe('failed')->and($transfer->fresh()->row_errors)->toHaveCount(1);
    $first = Product::where('product_code', 'RES-1')->sole();
    $first->update(['name' => 'Sonradan düzenlendi']);

    $transfer->update(['status' => 'completed', 'failure_message' => null]);
    Storage::disk('local')->delete($transfer->path);
    $category = Category::factory()->create(['slug' => 'yeni-kategori']);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::test(ManageDataFiles::class)->set('activeTab', 'import')
        ->assertSee('Başarısız')->assertSee('Kaldığı yerden sürdür')
        ->call('resumeImport', $transfer->id)->assertHasNoErrors();
    Artisan::call('queue:work', $worker);

    expect($transfer->fresh()->status)->toBe('completed')
        ->and($transfer->fresh()->processed_rows)->toBe(2)
        ->and($transfer->fresh()->row_errors)->toBe([])
        ->and($first->fresh()->name)->toBe('Sonradan düzenlendi')
        ->and(Product::where('product_code', 'RES-2')->sole()->category_id)->toBe($category->id);
});

test('non administrators cannot resume a stalled import from the panel', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::test(ManageDataFiles::class)->assertForbidden();
});

test('separate media workers finish imports once and backups wait for conversions', function () {
    $uuid = (string) Str::uuid();
    $source = UploadedFile::fake()->image('new.png', 80, 60);
    $path = "incoming/{$uuid}/new.png";
    Storage::disk('product_images')->put($path, file_get_contents($source->getRealPath()));
    Storage::disk('local')->put('import/images.csv', "product_code,name,product_uuid,image_paths\nIMG,Fotoğraf,{$uuid},{$path}\n");
    $transfer = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'images.csv');
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--memory' => 512, '--sleep' => 0]);
    expect($transfer->fresh()->processed_rows)->toBe(1);
    expect($transfer->fresh()->media_total)->toBe(1);
    expect($transfer->fresh()->status)->toBe('running');
    $media = CatalogMedia::query()->sole();
    expect($media->hasGeneratedConversion('detail'))->toBeFalse();
    expect(fn () => app(DataBackupService::class)->create(['database'], 'Beklemeli'))->toThrow(ValidationException::class);
    $transfer->update(['status' => 'failed']);
    $this->artisan('catalog:reset-demo')->assertExitCode(1);
    $this->assertDatabaseCount('products', 1);
    $transfer->update(['status' => 'running']);
    $entryId = DB::table('product_transfer_media')->value('id');
    $heldLock = Cache::store('file')->lock('product-media:'.$entryId, 150);
    $heldLock->get();
    try {
        $overlap = (new ProcessProductMedia($entryId))->withFakeQueueInteractions();
        app()->call([$overlap, 'handle']);
        $overlap->assertReleased(15);
    } finally {
        $heldLock->release();
    }

    Artisan::call('queue:work', ['connection' => 'product-media', '--queue' => 'product-media', '--stop-when-empty' => true, '--memory' => 512, '--sleep' => 0]);

    expect($transfer->fresh()->status)->toBe('completed');
    expect($transfer->fresh()->media_processed)->toBe(1);
    expect($media->fresh()->hasGeneratedConversion('detail'))->toBeTrue();
    $checksum = hash_file('sha256', $media->getPath('detail'));
    $transfer->update(['status' => 'running']);
    app()->call([new ProcessProductMedia(DB::table('product_transfer_media')->value('id')), 'handle']);
    expect($transfer->fresh()->status)->toBe('completed');
    expect($transfer->fresh()->media_processed)->toBe(1);
    expect(hash_file('sha256', $media->getPath('detail')))->toBe($checksum);
});

test('a changed source fails safely and resumes the same media UUID after repair', function () {
    $uuid = (string) Str::uuid();
    $upload = UploadedFile::fake()->image('source.png');
    $source = file_get_contents($upload->getRealPath());
    Storage::disk('product_images')->put("incoming/{$uuid}/source.png", $source);
    Storage::disk('local')->put('import/repair.csv', "product_code,name,product_uuid,image_paths\nREPAIR,Onarım,{$uuid},incoming/{$uuid}/source.png\n");
    $transfer = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'repair.csv');
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--memory' => 512, '--sleep' => 0]);
    $media = CatalogMedia::query()->sole();
    Storage::disk('product_images')->put($media->getPathRelativeToRoot(), 'changed');
    $job = new ProcessProductMedia(DB::table('product_transfer_media')->value('id'));
    expect(fn () => app()->call([$job, 'handle']))->toThrow(ValidationException::class);
    $job->failed(new RuntimeException('Exhausted retries'));
    expect($transfer->fresh()->status)->toBe('failed');
    Storage::disk('product_images')->put($media->getPathRelativeToRoot(), $source);

    app(ProductImportPipeline::class)->resume($transfer);
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers,product-media', '--stop-when-empty' => true, '--memory' => 512, '--sleep' => 0]);

    expect($transfer->fresh()->status)->toBe('completed');
    expect(CatalogMedia::query()->sole()->uuid)->toBe($media->uuid);
    expect($transfer->fresh()->media_failed)->toBe(0);
    expect($transfer->fresh()->media_errors)->toBe([]);
});

test('a pending conversion resolves its stable media UUID after numeric IDs are restored differently', function () {
    $uuid = (string) Str::uuid();
    $upload = UploadedFile::fake()->image('restored.png');
    Storage::disk('product_images')->put("incoming/{$uuid}/restored.png", file_get_contents($upload->getRealPath()));
    Storage::disk('local')->put('import/restored.csv', "product_code,name,product_uuid,image_paths\nRESTORED,Taşınan,{$uuid},incoming/{$uuid}/restored.png\n");
    $transfer = app(ProductTransferService::class)->queueImport(auth()->user(), null, 'restored.csv');
    Artisan::call('queue:work', ['connection' => 'product-transfers', '--queue' => 'product-transfers', '--stop-when-empty' => true, '--memory' => 512, '--sleep' => 0]);
    $media = CatalogMedia::query()->sole();
    $oldFolder = dirname($media->getPathRelativeToRoot());
    $attributes = $media->getAttributes();
    unset($attributes['id']);
    DB::table('media')->where('id', $media->id)->delete();
    $newId = DB::table('media')->insertGetId($attributes);
    Storage::disk('product_images')->move($oldFolder, $media->model_id.'/'.$newId);

    Artisan::call('queue:work', ['connection' => 'product-media', '--queue' => 'product-media', '--stop-when-empty' => true, '--memory' => 512, '--sleep' => 0]);

    expect($transfer->fresh()->status)->toBe('completed');
    expect(CatalogMedia::query()->sole()->uuid)->toBe($media->uuid);
    expect(CatalogMedia::query()->sole()->hasGeneratedConversion('detail'))->toBeTrue();
    expect(DB::table('product_transfer_media')->value('media_id'))->toBe($newId);
});
