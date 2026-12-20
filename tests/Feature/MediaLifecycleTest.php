<?php

use App\Filament\Resources\References\Pages\EditReference;
use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Reference;
use App\Models\Role;
use App\Models\Slide;
use App\Models\User;
use App\Services\ManagedFileService;
use App\Services\MediaLifecycleService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Exceptions\DiskCannotBeAccessed;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

uses(DatabaseMigrations::class);

function lifecycleDisks(): void
{
    foreach (['local', 'public', 'product_images', 'category_images', 'product_documents'] as $disk) {
        Storage::fake($disk);
    }
}

test('silinen medya rollback sonrasında asıl dosya ve dönüşümleriyle kalır', function () {
    lifecycleDisks();
    $media = Product::factory()->create()->addMedia(UploadedFile::fake()->image('ölçü.jpg', 100, 80))->toMediaCollection('gallery');
    $files = Storage::disk('product_images')->allFiles();
    try {
        DB::transaction(function () use ($media): void {
            $media->delete();
            Storage::disk('product_images')->assertExists($media->getPathRelativeToRoot());
            throw new RuntimeException('Rollback');
        });
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Rollback');
    }
    expect(CatalogMedia::find($media->id)->uuid)->toBe($media->uuid)->and(Storage::disk('product_images')->allFiles())->toBe($files);
    $this->artisan('catalog:media-reconcile', ['--grace-hours' => 0])->assertSuccessful();
    expect(Storage::disk('product_images')->allFiles())->toBe($files);
});

test('tekli ve çoklu koleksiyon değişikliği rollback ile tamamen geri alınır', function (string $collection) {
    lifecycleDisks();
    $product = Product::factory()->create();
    $old = $product->addMedia(UploadedFile::fake()->image('eski.jpg'))->toMediaCollection($collection);
    $new = null;
    try {
        DB::transaction(function () use ($product, $old, $collection, &$new): void {
            $new = $product->addMedia(UploadedFile::fake()->image('yeni.jpg'))->toMediaCollection($collection);
            if ($collection === 'gallery') {
                $old->delete();
            }
            throw new RuntimeException('Rollback');
        });
    } catch (RuntimeException) {
    }
    expect($product->fresh()->getMedia($collection)->pluck('uuid')->all())->toBe([$old->uuid]);
    Storage::disk('product_images')->assertExists($old->getPathRelativeToRoot());
    Storage::disk('product_images')->assertMissing($new->getPathRelativeToRoot());
    $this->artisan('catalog:media-reconcile', ['--grace-hours' => 0])->assertSuccessful();
    expect(Storage::disk('local')->files('media-lifecycle'))->toBe([]);
})->with(['gallery', 'social_image']);

test('iç işlem başarılı olsa da dış rollback yeni dosyayı temizler ve kaynağı korur', function () {
    lifecycleDisks();
    $product = Product::factory()->create();
    $source = UploadedFile::fake()->image('kaynak.png');
    $media = null;
    DB::beginTransaction();
    DB::transaction(function () use ($product, $source, &$media): void {
        $media = $product->addMedia($source)->toMediaCollection('gallery');
    });
    DB::rollBack();
    $this->assertDatabaseCount('media', 0);
    Storage::disk('product_images')->assertMissing($media->getPathRelativeToRoot());
    expect(is_file($source->getPathname()))->toBeTrue();
});

test('dönüşüm hatası eski tekli medyayı ve yükleme kaynağını korur', function () {
    lifecycleDisks();
    $category = Category::factory()->create();
    $old = $category->addMedia(UploadedFile::fake()->image('eski.png'))->toMediaCollection('cover');
    $source = UploadedFile::fake()->image('yeni.png');
    $this->mock(FileManipulator::class)->shouldReceive('createDerivedFiles')->once()->andThrow(new RuntimeException('Dönüşüm hatası'));
    expect(fn () => $category->addMedia($source)->toMediaCollection('cover'))->toThrow(RuntimeException::class, 'Dönüşüm hatası');
    expect($category->fresh()->getFirstMedia('cover')->uuid)->toBe($old->uuid)->and(is_file($source->getPathname()))->toBeTrue();
    $this->assertDatabaseCount('media', 1);
    Storage::disk('category_images')->assertExists($old->getPathRelativeToRoot());
    expect(Storage::disk('category_images')->directories((string) $category->id))->toHaveCount(1);
});

test('kalıcı ürün silme hatası tüm medya kayıtlarını ve dosyalarını geri getirir', function () {
    lifecycleDisks();
    $product = Product::factory()->create();
    foreach (range(1, 2) as $index) {
        $product->addMedia(UploadedFile::fake()->image("{$index}.jpg"))->toMediaCollection('gallery');
    }
    $product->delete();
    $files = Storage::disk('product_images')->allFiles();
    Product::deleted(function (): void {
        throw new RuntimeException('Ürün silinemedi');
    });
    expect(fn () => $product->forceDelete())->toThrow(RuntimeException::class, 'Ürün silinemedi');
    expect(Product::withTrashed()->find($product->id))->not->toBeNull()->and(Storage::disk('product_images')->allFiles())->toBe($files);
    $this->assertDatabaseCount('media', 2);
});

test('başarılı tekli değiştirme ve kalıcı içerik silme dosyaları commit sonrası temizler', function (string $type, string $collection, string $disk) {
    lifecycleDisks();
    $model = $type::factory()->create();
    $old = $model->addMedia(UploadedFile::fake()->image('eski.jpg'))->toMediaCollection($collection);
    $new = $model->fresh()->addMedia(UploadedFile::fake()->image('yeni.jpg'))->toMediaCollection($collection);
    Storage::disk($disk)->assertMissing($old->getPathRelativeToRoot());
    Storage::disk($disk)->assertExists($new->getPathRelativeToRoot());
    $model->delete();
    if (method_exists($model, 'isForceDeleting')) {
        Storage::disk($disk)->assertExists($new->getPathRelativeToRoot());
        $model->forceDelete();
    }
    $this->assertDatabaseCount('media', 0);
    expect(Storage::disk($disk)->allFiles())->toBe([]);
})->with([[Category::class, 'cover', 'category_images'], [Page::class, 'social_image', 'public'], [Slide::class, 'background', 'public']]);

test('dosya silme başarısızlığı kaydedilir ve tekrar çalıştırma güvenlidir', function () {
    lifecycleDisks();
    $media = Product::factory()->create()->addMedia(UploadedFile::fake()->image('urun.png'))->toMediaCollection('gallery');
    $disk = Storage::disk('product_images');
    $failing = Mockery::mock($disk);
    $failing->shouldReceive('deleteDirectory')->once()->andReturn(false);
    Storage::set('product_images', $failing);
    $media->delete();
    $this->assertDatabaseCount('media', 0);
    expect(Storage::disk('local')->files('media-lifecycle'))->toHaveCount(1);
    Storage::set('product_images', $disk);
    $this->artisan('catalog:media-reconcile')->assertSuccessful();
    $this->artisan('catalog:media-reconcile')->assertSuccessful();
    $disk->assertMissing($media->getPathRelativeToRoot());
    expect(Storage::disk('local')->files('media-lifecycle'))->toBe([]);
});

test('boş sahte bozuk uzantısı uyumsuz ve aşırı pikselli görseller yazılmaz', function (string $kind) {
    lifecycleDisks();
    $product = Product::factory()->create();
    $valid = UploadedFile::fake()->image('gercek.png');
    $file = match ($kind) {
        'empty' => UploadedFile::fake()->createWithContent('bos.jpg', ''),
        'spoof' => UploadedFile::fake()->createWithContent('sahte.jpg', '<?php echo 1;'),
        'extension' => UploadedFile::fake()->createWithContent('gorsel.webp', file_get_contents($valid->getPathname())),
        'corrupt' => UploadedFile::fake()->createWithContent('bozuk.png', substr(file_get_contents($valid->getPathname()), 0, 40)),
        'pixels' => UploadedFile::fake()->image('buyuk.png', 5001, 1),
    };
    try {
        $product->addMedia($file)->toMediaCollection('gallery');
        test()->fail('Geçersiz dosya kabul edildi.');
    } catch (ValidationException|FileUnacceptableForCollection $exception) {
        expect($exception->getMessage())->not->toBeEmpty();
    }
    $this->assertDatabaseCount('media', 0);
    expect(Storage::disk('product_images')->allFiles())->toBe([]);
})->with(['empty', 'spoof', 'extension', 'corrupt', 'pixels']);

test('aynı isimli ve aynı içerikli yüklemeler birbirini ezmez', function () {
    lifecycleDisks();
    $product = Product::factory()->create();
    $source = UploadedFile::fake()->image('Türkçe ölçü.png');
    $first = $product->addMedia($source)->preservingOriginal()->toMediaCollection('gallery');
    $second = $product->addMedia($source)->preservingOriginal()->toMediaCollection('gallery');
    expect($first->uuid)->not->toBe($second->uuid)->and($first->original_checksum)->toBe($second->original_checksum)
        ->and($first->getPathRelativeToRoot())->not->toBe($second->getPathRelativeToRoot());
    $first->delete();
    Storage::disk('product_images')->assertExists($second->getPathRelativeToRoot());
});

test('medya konumu ve sahipliği değiştirilemez ancak alt metin ve sıra düzenlenebilir', function (string $field) {
    lifecycleDisks();
    $media = Product::factory()->create()->addMedia(UploadedFile::fake()->image('urun.png'))->toMediaCollection('gallery');
    $path = $media->getPathRelativeToRoot();
    expect(fn () => $media->update([$field => match ($field) {
        'model_id' => Product::factory()->create()->id, 'disk', 'conversions_disk' => 'public',
        'model_type' => Category::class, 'file_name' => '../baska.png',
    }]))->toThrow(ValidationException::class);
    $media = $media->fresh();
    $media->setCustomProperty('alt', 'Ölçü')->forceFill(['order_column' => 2, 'name' => 'Yeni görünen ad'])->save();
    expect($media->fresh()->getCustomProperty('alt'))->toBe('Ölçü')->and($media->fresh()->order_column)->toBe(2);
    Storage::disk('product_images')->assertExists($path);
})->with(['model_id', 'model_type', 'disk', 'conversions_disk', 'file_name']);

test('işlem günlüğü olmayan sahipsiz dosya otomatik silinmez', function () {
    lifecycleDisks();
    Storage::disk('product_images')->put('999/999/orphan.jpg', 'koru');
    $this->artisan('catalog:media-reconcile', ['--grace-hours' => 0])->assertSuccessful();
    Storage::disk('product_images')->assertExists('999/999/orphan.jpg');
    $this->artisan('catalog:media-report')->expectsOutputToContain('Kayıtsız medya klasörü')->assertSuccessful();
});

test('başka içerikte kullanılan fiziksel medya dosyası silinmez', function () {
    lifecycleDisks();
    $public = Storage::disk('public');
    config(['filesystems.disks.product_images.root' => $public->path('images/product')]);
    Storage::forgetDisk('product_images');
    $media = Product::factory()->create()->addMedia(UploadedFile::fake()->image('urun.png'))->toMediaCollection('gallery');
    $path = 'images/product/'.$media->getPathRelativeToRoot();
    $reference = Reference::factory()->create(['logo' => $path]);
    $media->delete();
    $public->assertExists($path);
    $this->artisan('catalog:media-reconcile')->assertFailed();
    $public->assertExists($path);
    DB::table('references')->where('id', $reference->id)->delete();
    $this->artisan('catalog:media-reconcile')->assertSuccessful();
    $public->assertMissing($path);
});

test('asıl dosya yazma hatasında kayıt ve yeni dosya kalmaz', function () {
    lifecycleDisks();
    $product = Product::factory()->create();
    $disk = Storage::disk('product_images');
    $failing = Mockery::mock($disk);
    $failing->shouldReceive('put')->once()->andReturn(false);
    Storage::set('product_images', $failing);
    $source = UploadedFile::fake()->image('kaynak.png');
    expect(fn () => $product->addMedia($source)->toMediaCollection('gallery'))->toThrow(DiskCannotBeAccessed::class);
    $this->assertDatabaseCount('media', 0);
    expect($disk->allFiles())->toBe([])->and(is_file($source->getPathname()))->toBeTrue();
});

test('işlem günlüğü yazılamazsa medya yüklenmez', function () {
    lifecycleDisks();
    $product = Product::factory()->create();
    $local = Storage::disk('local');
    $failing = Mockery::mock($local);
    $failing->shouldReceive('put')->once()->andReturn(false);
    Storage::set('local', $failing);
    expect(fn () => $product->addMedia(UploadedFile::fake()->image('kaynak.png'))->toMediaCollection('gallery'))->toThrow(RuntimeException::class, 'işlem günlüğü');
    $this->assertDatabaseCount('media', 0);
    expect(Storage::disk('product_images')->allFiles())->toBe([]);
});

test('görselin piksel belleği sınırı önceden denetlenir', function () {
    lifecycleDisks();
    $product = Product::factory()->create();
    $file = UploadedFile::fake()->image('buyuk.png', 3000, 2000);
    $previous = ini_get('memory_limit');
    ini_set('memory_limit', (string) (memory_get_usage(true) + 32 * 1024 * 1024));
    try {
        expect(fn () => $product->addMedia($file)->toMediaCollection('gallery'))->toThrow(ValidationException::class, 'bellek bütçesini');
    } finally {
        ini_set('memory_limit', $previous);
    }
    $this->assertDatabaseCount('media', 0);
});

test('günlükteki yol değiştirilerek başka dizin silinemez', function () {
    lifecycleDisks();
    $media = Product::factory()->create()->addMedia(UploadedFile::fake()->image('urun.png'))->toMediaCollection('gallery');
    $service = app(MediaLifecycleService::class);
    $path = $service->track($media, 'delete');
    $data = json_decode(Storage::disk('local')->get($path), true, flags: JSON_THROW_ON_ERROR);
    $data['media']['file_name'] = '../../koru.png';
    Storage::disk('local')->put($path, json_encode($data, JSON_THROW_ON_ERROR));
    expect($service->reconcile($path))->toBeFalse()->and($service->reconcile('../'.$path))->toBeFalse();
    Storage::disk('product_images')->assertExists($media->getPathRelativeToRoot());
});

test('PDF belgesi kimlik ve silme yaşam döngüsünü kullanır', function () {
    lifecycleDisks();
    $product = Product::factory()->create();
    $media = $product->addMedia(UploadedFile::fake()->createWithContent('belge.pdf', "%PDF-1.4\n1 0 obj <</Type /Catalog>> endobj\n%%EOF"))->toMediaCollection('documents');
    expect($media->original_checksum)->not->toBeEmpty();
    Storage::disk('product_documents')->assertExists($media->getPathRelativeToRoot());
    $media->delete();
    Storage::disk('product_documents')->assertMissing($media->getPathRelativeToRoot());
});

test('rapor eksik dönüşümü ve sahipsiz medya kaydını dosyaları değiştirmeden gösterir', function () {
    lifecycleDisks();
    $product = Product::factory()->create();
    $media = $product->addMedia(UploadedFile::fake()->image('urun.png'))->toMediaCollection('gallery');
    Storage::disk('product_images')->delete($media->getPathRelativeToRoot('thumb'));
    $this->artisan('catalog:media-report')->expectsOutputToContain('Eksik dönüşüm')->assertSuccessful();
    DB::table('products')->where('id', $product->id)->delete();
    $this->artisan('catalog:media-report')->expectsOutputToContain('içerik kaydı bulunamadı')->assertSuccessful();
    Storage::disk('product_images')->assertExists($media->getPathRelativeToRoot());
});

test('panelde logo kaydı başarısız olursa yeni dosya temizlenir eski logo korunur', function () {
    lifecycleDisks();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    $source = UploadedFile::fake()->image('eski.png');
    Storage::disk('public')->put('reference-logos/eski.png', file_get_contents($source->getPathname()));
    $reference = Reference::factory()->create(['logo' => 'reference-logos/eski.png']);
    $page = Livewire::test(EditReference::class, ['record' => $reference->id])->set('data.logo', [])->set('data.logo.new', UploadedFile::fake()->image('yeni.png'));
    Reference::updated(function (Reference $record): void {
        expect($record->logo)->not->toBe('reference-logos/eski.png');
        Storage::disk('public')->assertExists($record->logo);
        throw new RuntimeException('Kayıt hatası');
    });
    expect(fn () => $page->call('save')->assertHasNoFormErrors())->toThrow(RuntimeException::class, 'Kayıt hatası');
    expect($reference->fresh()->logo)->toBe('reference-logos/eski.png')->and(Storage::disk('public')->allFiles('reference-logos'))->toBe(['reference-logos/eski.png']);
});

test('yönetilen dosya silme hatası günlükten yeniden denenir', function () {
    lifecycleDisks();
    $disk = Storage::disk('public');
    $disk->put('reference-logos/eski.png', 'ornek');
    $failing = Mockery::mock($disk);
    $failing->shouldReceive('delete')->once()->andReturn(false);
    Storage::set('public', $failing);
    app(ManagedFileService::class)->defer('public', 'reference-logos/eski.png');
    expect(Storage::disk('local')->files('media-lifecycle'))->toHaveCount(1);
    Storage::set('public', $disk);
    $this->artisan('catalog:media-reconcile')->assertSuccessful();
    $disk->assertMissing('reference-logos/eski.png');
});

test('kesilen yönetilen yükleme bekleme süresinden sonra temizlenir', function () {
    lifecycleDisks();
    $this->freezeTime();
    $disk = Storage::disk('public');
    app(MediaLifecycleService::class)->trackManaged('public', 'site-branding/yeni.png', 'upload');
    $disk->put('site-branding/yeni.png', 'ornek');
    $this->artisan('catalog:media-reconcile')->assertSuccessful();
    $disk->assertExists('site-branding/yeni.png');
    $this->travel(25)->hours();
    $this->artisan('catalog:media-reconcile')->assertSuccessful();
    $disk->assertMissing('site-branding/yeni.png');
});

test('asıl JPEG metadata taşır türetilen WebP metadata içermez', function () {
    lifecycleDisks();
    $file = UploadedFile::fake()->image('orijinal.jpg', 300, 200);
    $bytes = file_get_contents($file->getPathname());
    $marker = 'D02-PRIVATE-METADATA';
    $bytes = substr($bytes, 0, 2)."\xFF\xFE".pack('n', strlen($marker) + 2).$marker.substr($bytes, 2);
    $media = Product::factory()->create()->addMedia(UploadedFile::fake()->createWithContent('orijinal.jpg', $bytes))->toMediaCollection('gallery');
    $disk = Storage::disk('product_images');
    expect($disk->get($media->getPathRelativeToRoot()))->toContain($marker)
        ->and($disk->get($media->getPathRelativeToRoot('thumb')))->not->toContain($marker)
        ->and($disk->get($media->getPathRelativeToRoot('detail')))->not->toContain($marker);
});
