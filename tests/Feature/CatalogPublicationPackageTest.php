<?php

use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Services\ResponsiveImageService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(DatabaseMigrations::class);

test('a prepared publication restores every catalog file option code and UUID against the real SQL package', function () {
    $directory = rtrim(getenv('CATALOG_PUBLICATION_PACKAGE'), '/\\');
    $manifest = json_decode(File::get($directory.'/03_DOGRULAMA.json'), true, flags: JSON_THROW_ON_ERROR);
    $public = Storage::fake('public');
    Storage::fake('local');
    foreach (['product_images' => 'images/product', 'category_images' => 'images/category', 'product_documents' => 'documents/product'] as $disk => $path) {
        config(['filesystems.disks.'.$disk.'.root' => $public->path($path)]);
        Storage::forgetDisk($disk);
    }
    foreach ($manifest['artifacts'] as $file => $attributes) {
        expect(hash_file('sha256', $directory.'/'.$file))->toBe($attributes['sha256']);
    }
    $user = User::factory()->create();
    $page = Page::factory()->create();
    $pageMedia = $page->addMedia(UploadedFile::fake()->image('retained-page.png'))->toMediaCollection('social_image');
    $zip = new ZipArchive;
    expect($zip->open($directory.'/02_GORSELLER_VE_BELGELER.zip', ZipArchive::CHECKCONS))->toBeTrue();
    try {
        foreach ($manifest['files'] as $path => $checksum) {
            expect($path)->toMatch('~^(?:images/(?:product|category|optimized)|documents/product)/[a-zA-Z0-9/_\-.]+$~')
                ->not->toContain('..');
            $content = $zip->getFromName($path);
            expect($content)->not->toBeFalse();
            expect(hash('sha256', $content))->toBe($checksum);
            $public->put($path, $content);
        }
    } finally {
        $zip->close();
    }
    $reset = File::get($directory.'/00_ESKI_KATALOG_VERILERINI_SIL.sql');
    $sql = File::get($directory.'/01_KATALOG.sql');
    DB::unprepared($reset);
    DB::unprepared($sql);
    expect(Product::withTrashed()->count())->toBe($manifest['products'])
        ->and(Category::withTrashed()->count())->toBe($manifest['categories'])
        ->and(CatalogMedia::count())->toBe(count($manifest['media']) + 1)
        ->and(User::find($user->id))->not->toBeNull()
        ->and(Page::find($page->id))->not->toBeNull();
    $products = Product::withTrashed()->get()->keyBy('uuid');
    $media = CatalogMedia::all()->keyBy('uuid');
    $fileCount = count($public->allFiles());
    foreach ($manifest['media'] as $expected) {
        $item = $media[$expected['uuid']];
        expect($item->model_type)->toBe($expected['model_type'])
            ->and($item->model_id)->toBe($expected['model_id'])
            ->and($item->product_uuid)->toBe($expected['product_uuid'])
            ->and(hash_file('sha256', $item->getPath()))->toBe($expected['checksum']);
        if ($item->product_uuid) {
            expect($products[$item->product_uuid]->id)->toBe($item->model_id);
        }
        if (in_array($item->collection_name, ['gallery', 'cover'], true)) {
            expect(is_file($item->getPath('thumb')))->toBeTrue()->and(is_file($item->getPath('detail')))->toBeTrue();
            $profile = app(ResponsiveImageService::class)->forMedia($item, 'product-card');
            expect($profile['srcset'])->not->toBe('');
        }
    }
    expect(count($public->allFiles()))->toBe($fileCount)
        ->and(is_file($media[$pageMedia->uuid]->getPath()))->toBeTrue();
    $checkedOptions = 0;
    if (is_file($directory.'/family-options.json')) {
        $byCode = $products->keyBy('product_code');
        foreach (json_decode(File::get($directory.'/family-options.json'), true, flags: JSON_THROW_ON_ERROR) as $option) {
            $description = html_entity_decode(strip_tags($byCode[$option['family_code']]->description), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            expect($description)->toContain($option['product_code']);
            $checkedOptions++;
        }
    }
    DB::unprepared($reset);
    DB::unprepared($sql);
    expect(Product::withTrashed()->count())->toBe($manifest['products'])
        ->and(Category::withTrashed()->count())->toBe($manifest['categories'])
        ->and(CatalogMedia::count())->toBe(count($manifest['media']) + 1)
        ->and(CatalogMedia::where('uuid', $pageMedia->uuid)->exists())->toBeTrue();
    $result = ['products' => $manifest['products'], 'categories' => $manifest['categories'], 'media' => count($manifest['media']), 'files_verified' => count($manifest['files']), 'option_codes_verified' => $checkedOptions, 'repeated_install' => true, 'unrelated_page_and_user_preserved' => true];
    File::put(storage_path('framework/testing/catalog-publication-package-result.json'), json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
})->skip(fn (): bool => ! getenv('CATALOG_PUBLICATION_PACKAGE'), 'Gerçek paket doğrulaması için CATALOG_PUBLICATION_PACKAGE klasörünü belirtin.')->group('catalog-publication');
