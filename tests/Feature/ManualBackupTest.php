<?php

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\BackupHistory;
use App\Services\BackupInventoryService;
use App\Services\DataBackupService;
use App\Services\DataFileBrowser;
use App\Services\MediaLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Backup\Events\BackupZipWasCreated;
use Spatie\Backup\Events\DumpingDatabase;
use Spatie\Backup\Exceptions\BackupFailed;

uses(RefreshDatabase::class);

function manualBackupDisks(): void
{
    foreach (['local', 'public', 'product_images', 'category_images', 'product_documents'] as $disk) {
        Storage::fake($disk);
    }
}

test('tam yedek bekleyen silme günlüğünü ilgili medya ve SQL ile doğrular', function () {
    if (! config('database.connections.mysql.dump.dump_binary_path')) {
        $this->markTestSkipped('SQL döküm aracı için DB_DUMP_BINARY_PATH gerekir.');
    }
    manualBackupDisks();
    $media = Product::factory()->create()->addMedia(UploadedFile::fake()->image('yedek.jpg'))->toMediaCollection('gallery');
    $journal = app(MediaLifecycleService::class)->track($media, 'delete');
    $filename = app(DataBackupService::class)->create(['database', 'images', 'files'], 'Tam medya');
    $disk = Storage::disk('local');
    $manifest = app(BackupInventoryService::class)->verifyArchive($disk->path('backup/'.$filename));

    expect($manifest['media_journal_count'])->toBe(1)
        ->and($manifest['files'])->toHaveKeys(['db-dumps/database.sql', 'private/'.$journal, $manifest['media'][0]['archive_path']]);
    $disk->assertExists($journal);
    Storage::disk('product_images')->assertExists($media->getPathRelativeToRoot());
    $this->assertDatabaseHas('media', ['uuid' => $media->uuid]);
});

test('tamamlanmamış medya yüklemesi yedeği yayımlamadan durdurur', function () {
    manualBackupDisks();
    $media = Product::factory()->create()->addMedia(UploadedFile::fake()->image('yedek.png'))->toMediaCollection('gallery');
    $journal = app(MediaLifecycleService::class)->track($media, 'upload');

    expect(fn () => app(DataBackupService::class)->create(['images'], 'Devam eden yükleme'))->toThrow(ValidationException::class);
    expect(Storage::disk('local')->files('backup'))->toBeEmpty();
    Storage::disk('local')->assertExists($journal);
    expect(array_values(app(BackupHistory::class)->all())[0]['status'])->toBe('failed');
});

test('kopyalanan dosya SQL dökümü sırasında değişirse yedek reddedilir', function () {
    if (! config('database.connections.mysql.dump.dump_binary_path')) {
        $this->markTestSkipped('SQL döküm aracı için DB_DUMP_BINARY_PATH gerekir.');
    }
    manualBackupDisks();
    $disk = Storage::disk('public');
    $disk->put('images/live.png', 'ilk örnek');
    Event::listen(DumpingDatabase::class, fn () => $disk->put('images/live.png', 'eşzamanlı değişiklik'));

    expect(fn () => app(DataBackupService::class)->create(['database', 'images'], 'Değişen dosya'))->toThrow(RuntimeException::class);
    expect(Storage::disk('local')->files('backup'))->toBeEmpty()
        ->and(Storage::disk('local')->allFiles('.backup-staging'))->toBeEmpty();
});

test('sıkıştırma kesilirse başarılı geçmiş veya indirilebilir dosya oluşmaz', function () {
    manualBackupDisks();
    Event::listen(BackupZipWasCreated::class, function (): void {
        throw new RuntimeException('Kontrollü kesinti');
    });
    expect(fn () => app(DataBackupService::class)->create(['images'], 'Kesinti'))->toThrow(BackupFailed::class);

    $backup = array_values(app(BackupHistory::class)->all())[0];
    expect($backup['status'])->toBe('failed')->and($backup['finished_at'])->not->toBeNull()->and($backup['bytes'])->toBeNull();
    expect(Storage::disk('local')->files('backup'))->toBeEmpty()
        ->and(Storage::disk('local')->allFiles('.backup-staging'))->toBeEmpty();
});

test('işleyici kaybından kalan yedek geçmişte kesildi görünür ve indirilemez', function () {
    manualBackupDisks();
    $history = app(BackupHistory::class);
    $record = $history->register(['images'], 'Kesilen işlem', null);
    $history->record($record, 'running', 'ZIP yazılıyordu.');
    Storage::disk('local')->put('backup/'.$record['filename'], 'tamamlanmamış çıktı');
    $user = User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));

    $this->actingAs($user)->get(route('admin.data-files.backup', $record['filename']))->assertNotFound();
    $rows = app(DataFileBrowser::class)->records('backup');
    expect($rows[$record['filename']]['status'])->toBe('Kesildi')->and($rows[$record['filename']]['downloadable'])->toBeFalse();

    app(DataBackupService::class)->create(['images'], 'Yeni işlem');
    expect($history->find($record['id'])['status'])->toBe('interrupted');
});

test('zaman aşımı kaydıyla kalan özel geçici çıktı bir sonraki elle çalıştırmada temizlenir', function () {
    manualBackupDisks();
    $history = app(BackupHistory::class);
    $record = $history->register(['images'], 'Zaman aşımı', null);
    $history->record($record, 'running', 'ZIP yazılıyordu.');
    $workingFile = '.backup-staging/'.$record['id'].'/gecici.zip';
    Storage::disk('local')->put($workingFile, 'tamamlanmamış çıktı');
    app(DataBackupService::class)->fail($record['id'], 'İşleyici durdu.', 'interrupted');

    app(DataBackupService::class)->create(['images'], 'Yeni işlem');

    Storage::disk('local')->assertMissing($workingFile);
    expect($history->find($record['id'])['status'])->toBe('interrupted');
});

test('ZIP içeriğinde eksik veya envanter dışı dosya varsa doğrulanmaz', function (string $change) {
    manualBackupDisks();
    Storage::disk('public')->put('images/item.png', 'örnek');
    $filename = app(DataBackupService::class)->create(['images'], 'Doğrulama');
    $path = Storage::disk('local')->path('backup/'.$filename);
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    if ($change === 'extra') {
        $zip->addFromString('public/images/extra.png', 'fazladan');
    } else {
        $zip->deleteName('public/images/item.png');
    }
    $zip->close();

    expect(fn () => app(BackupInventoryService::class)->verifyArchive($path))->toThrow(RuntimeException::class);
})->with(['extra', 'missing']);
