<?php

use App\Models\CatalogMedia;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Services\BackupInventoryService;
use App\Services\CatalogIdentityService;
use App\Services\DataBackupService;
use App\Services\ProductTransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Backup\Events\BackupZipWasCreated;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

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

test('import rejects another products path or UUID and preserves its existing gallery', function () {
    $owner = Product::factory()->create();
    $target = Product::factory()->create();
    $sourceImage = $owner->addMedia(UploadedFile::fake()->image('owner.png'))->toMediaCollection('gallery');
    $targetImage = $target->addMedia(UploadedFile::fake()->image('target.png'))->toMediaCollection('gallery');

    $transfer = importIdentityRows([
        ['product_code', 'name', 'product_uuid', 'image_paths', 'media_uuids'],
        [$target->product_code, 'Yanlış yol', $target->uuid, $sourceImage->getPathRelativeToRoot(), ''],
        [$target->product_code, 'Yanlış UUID', $target->uuid, $targetImage->getPathRelativeToRoot(), $sourceImage->uuid],
    ]);
    expect($transfer->fresh()->row_errors)->toHaveCount(2)
        ->and($target->fresh()->name)->toBe($target->name)
        ->and($target->fresh()->getMedia('gallery')->modelKeys())->toBe([$targetImage->id]);
});

test('an old spreadsheet cannot overwrite a product whose code has changed or been reused', function () {
    $product = Product::factory()->create(['product_code' => 'OLD']);
    $uuid = $product->uuid;
    $product->update(['product_code' => 'NEW']);
    $replacement = Product::factory()->create(['product_code' => 'OLD']);
    $transfer = importIdentityRows([
        ['product_code', 'name', 'product_uuid'],
        ['OLD', 'Eski dosya', $uuid],
    ]);
    expect($transfer->fresh()->row_errors)->toHaveCount(1)
        ->and($product->fresh()->product_code)->toBe('NEW')
        ->and($replacement->fresh()->name)->toBe($replacement->name);
});

test('UUID references survive numeric product and media ID changes', function () {
    $product = Product::factory()->create(['product_code' => 'STABLE']);
    $media = $product->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('gallery');
    $reference = app(CatalogIdentityService::class)->reference($product, $media);
    $oldPath = $media->getPathRelativeToRoot();
    $oldFolder = dirname($oldPath);
    $newProductId = $product->id + 10000;
    $newMediaId = $media->id + 10000;
    DB::table('products')->where('id', $product->id)->update(['id' => $newProductId]);
    DB::table('media')->where('id', $media->id)->update(['id' => $newMediaId, 'model_id' => $newProductId]);
    Storage::disk('product_images')->move($oldFolder, "{$newProductId}/{$newMediaId}");
    $other = Product::factory()->create();
    $otherMedia = $other->addMedia(UploadedFile::fake()->image('other.png'))->toMediaCollection('gallery');
    DB::table('media')->where('id', $otherMedia->id)->update(['id' => $media->id]);

    $transfer = importIdentityRows([
        ['product_code', 'name', 'product_uuid', 'image_paths', 'media_uuids', 'image_checksums'],
        ['STABLE', 'Taşınan ürün', $product->uuid, $oldPath, $reference['uuid'], $reference['checksum']],
    ]);
    expect($transfer->fresh()->row_errors)->toBe([])
        ->and(Product::findOrFail($newProductId)->name)->toBe('Taşınan ürün')
        ->and(CatalogMedia::query()->count())->toBe(2);
});

test('repeated imports keep media UUIDs stable and do not duplicate images', function () {
    $uuid = (string) Str::uuid();
    $mediaUuid = (string) Str::uuid();
    $path = "incoming/{$uuid}/new.png";
    $file = UploadedFile::fake()->image('new.png');
    Storage::disk('product_images')->put($path, file_get_contents($file->getRealPath()));
    $checksum = hash_file('sha256', $file->getRealPath());
    $rows = [
        ['product_code', 'name', 'product_uuid', 'image_paths', 'media_uuids', 'image_checksums'],
        ['REPEAT', 'Tek görsel', $uuid, $path, $mediaUuid, $checksum],
    ];
    expect(importIdentityRows($rows)->fresh()->row_errors)->toBe([]);
    expect(importIdentityRows($rows)->fresh()->row_errors)->toBe([]);
    expect(Product::query()->count())->toBe(1)
        ->and(CatalogMedia::query()->sole()->uuid)->toBe($mediaUuid);
});

test('changed or missing files become row errors without clearing the gallery', function (bool $missing) {
    $product = Product::factory()->create();
    $media = $product->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('gallery');
    if ($missing) {
        Storage::disk('product_images')->delete($media->getPathRelativeToRoot());
    } else {
        Storage::disk('product_images')->put($media->getPathRelativeToRoot(), 'changed bytes');
    }
    $transfer = importIdentityRows([
        ['product_code', 'name', 'image_paths', 'media_uuids'],
        [$product->product_code, 'Değişmemeli', $media->getPathRelativeToRoot(), $media->uuid],
    ]);
    expect($transfer->fresh()->row_errors)->toHaveCount(1)
        ->and($product->fresh()->name)->toBe($product->name)
        ->and($product->fresh()->getMedia('gallery'))->toHaveCount(1);
})->with([true, false]);

test('an interrupted media write rolls back the product and new files', function () {
    $file = UploadedFile::fake()->image('new.png');
    $product = Product::factory()->create();
    $original = $product->addMedia(UploadedFile::fake()->image('original.png'))->toMediaCollection('gallery');
    $path = "incoming/{$product->uuid}/new.png";
    Storage::disk('product_images')->put($path, file_get_contents($file->getRealPath()));
    Event::listen(MediaHasBeenAddedEvent::class, function (): never {
        throw ValidationException::withMessages(['image_paths' => 'Kesinti benzetimi']);
    });
    $transfer = importIdentityRows([
        ['product_code', 'name', 'image_paths'],
        [$product->product_code, 'Yarım kalan', $path],
    ]);
    expect($transfer->fresh()->row_errors)->toHaveCount(1)
        ->and($product->fresh()->name)->toBe($product->name)
        ->and($product->fresh()->getMedia('gallery')->modelKeys())->toBe([$original->id]);
    Storage::disk('product_images')->assertExists($original->getPathRelativeToRoot());
    expect(Storage::disk('product_images')->directories((string) $product->id))->toHaveCount(1);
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

/** @param list<list<string>> $rows */
function importIdentityRows(array $rows): ProductTransfer
{
    $handle = fopen('php://temp', 'w+');
    foreach ($rows as $row) {
        fputcsv($handle, $row, ',', '"', '');
    }
    rewind($handle);
    Storage::disk('local')->put('import/identity.csv', stream_get_contents($handle));
    fclose($handle);
    $transfer = ProductTransfer::factory()->create(['direction' => 'import', 'format' => 'csv', 'path' => 'import/identity.csv']);
    app(ProductTransferService::class)->import($transfer);

    return $transfer;
}
