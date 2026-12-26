<?php

use App\Models\Product;
use App\Services\BackupInventoryService;
use App\Services\CatalogIdentityService;
use App\Services\DataBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Backup\Events\BackupZipWasCreated;

uses(RefreshDatabase::class);

beforeEach(function () {
    $local = Storage::fake('local');
    Storage::fake('public');
    Storage::fake('product_images');
    Storage::fake('category_images');
    Storage::fake('product_documents');
    config(['backup.backup.temporary_directory' => $local->path('.backup-temp')]);
    app()->setLocale('tr');
});

test('product and media UUIDs are immutable while ID based paths stay intact', function () {
    $product = Product::factory()->create();
    $media = $product->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('gallery');
    $identity = app(CatalogIdentityService::class);

    expect(Str::isUuid($product->uuid))->toBeTrue()
        ->and(Str::isUuid($media->uuid))->toBeTrue()
        ->and($media->product_uuid)->toBe($product->uuid)
        ->and($media->getPathRelativeToRoot())->toBe("{$product->id}/{$media->id}/cover.png")
        ->and($identity->reference($product, $media)['checksum'])->toBe(hash_file('sha256', $media->getPath()));

    expect(fn () => $product->forceFill(['uuid' => (string) Str::uuid()])->save())->toThrow(ValidationException::class);
    expect(fn () => $media->forceFill(['uuid' => (string) Str::uuid()])->save())->toThrow(ValidationException::class);
});

test('media cannot be reassigned to another product through model writes', function () {
    $source = Product::factory()->create();
    $other = Product::factory()->create();
    $media = $source->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('gallery');
    expect(fn () => $media->forceFill(['model_id' => $other->id, 'product_uuid' => $other->uuid])->save())
        ->toThrow(ValidationException::class);
    expect($media->fresh()->model_id)->toBe($source->id);
});

test('backup inventory checks UUID ownership and all archived file checksums', function () {
    $product = Product::factory()->create();
    $media = $product->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('gallery');
    $filename = app(DataBackupService::class)->create(['images'], 'UUID');
    $path = Storage::disk('local')->path('backup/'.$filename);
    $inventory = app(BackupInventoryService::class);
    $manifest = $inventory->verifyArchive($path);
    expect($manifest['products'][0]['uuid'])->toBe($product->uuid)
        ->and($manifest['media'][0]['uuid'])->toBe($media->uuid);
    $inventory->verifyRestoredCatalog($manifest);

    $zip = new ZipArchive;
    $zip->open($path);
    $zip->addFromString($manifest['media'][0]['archive_path'], 'changed');
    $zip->close();
    expect(fn () => $inventory->verifyArchive($path))->toThrow(RuntimeException::class);
});

test('an immutable snapshot keeps its original contents when live data changes during compression', function (string $change) {
    $product = Product::factory()->create();
    $media = $product->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('gallery');
    Event::listen(BackupZipWasCreated::class, function () use ($change, $product, $media): void {
        match ($change) {
            'product' => $product->update(['name' => 'Changed during backup']),
            'file' => Storage::disk('product_images')->put($media->getPathRelativeToRoot(), 'changed'),
            'delete' => $media->delete(),
        };
    });
    $originalName = $product->name;
    $filename = app(DataBackupService::class)->create(['images'], 'Çakışan yedek');
    $manifest = app(BackupInventoryService::class)->verifyArchive(Storage::disk('local')->path('backup/'.$filename));
    expect($manifest['products'][0]['attributes']['name'])->toBe($originalName)
        ->and($manifest['media'][0]['checksum'])->toBe($media->original_checksum);
    expect(Storage::disk('local')->allFiles('.backup-staging'))->toBeEmpty();
})->with(['product', 'file', 'delete']);
