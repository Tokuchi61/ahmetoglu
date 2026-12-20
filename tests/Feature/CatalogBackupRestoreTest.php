<?php

use App\Models\CatalogMedia;
use App\Models\Product;
use App\Services\BackupInventoryService;
use App\Services\DataBackupService;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\Events\BackupZipWasCreated;
use Spatie\Backup\Events\DumpingDatabase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

uses(DatabaseMigrations::class);

test('a full SQL and file backup can restore an empty catalog with the same UUID ownership', function () {
    $directory = config('database.connections.mysql.dump.dump_binary_path');
    $finder = new ExecutableFinder;
    $mysql = $directory ? $directory.DIRECTORY_SEPARATOR.(PHP_OS_FAMILY === 'Windows' ? 'mysql.exe' : 'mysql') : $finder->find('mysql');
    $dump = $directory ? $directory.DIRECTORY_SEPARATOR.(PHP_OS_FAMILY === 'Windows' ? 'mysqldump.exe' : 'mysqldump') : $finder->find('mysqldump');
    if (! $mysql || ! $dump || ! is_file($mysql) || ! is_file($dump)) {
        $message = 'SQL geri yükleme testi için mysql ve mysqldump istemcileri gerekiyor.';
        if (getenv('REQUIRE_CATALOG_RESTORE_TEST') === '1') {
            $this->fail($message);
        }
        $this->markTestSkipped($message);
    }

    $disk = Storage::fake('local');
    Storage::fake('public');
    Storage::fake('product_images');
    Storage::fake('category_images');
    Storage::fake('product_documents');
    config(['backup.backup.temporary_directory' => $disk->path('.backup-temp')]);
    config(['media-library.image_generators' => []]);
    $this->seed(ProductCatalogSeeder::class);
    $product = Product::query()->firstOrFail();
    $media = $product->getFirstMedia('gallery');
    $originalProducts = Product::query()->orderBy('id')->get()->map->getAttributes()->all();
    $originalMedia = CatalogMedia::query()->orderBy('id')->get()->map->getAttributes()->all();
    $originalPath = $media->getPathRelativeToRoot();
    expect(DB::transactionLevel())->toBe(0);
    expect(DB::table('information_schema.TABLES')->where('TABLE_SCHEMA', DB::getDatabaseName())
        ->where('TABLE_NAME', 'products')->value('ENGINE'))->toBe('InnoDB');
    $concurrentWrite = static function () use ($product): string {
        $config = config('database.connections.mysql');
        $script = <<<'PHP'
            $config = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
            if ($config["database"] !== "ahmetoglu_app_02") {
                exit(3);
            }
            $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=ahmetoglu_app_02", $config["username"], $config["password"]);
            $pdo->exec("SET SESSION innodb_lock_wait_timeout = 1");
            try {
                $statement = $pdo->prepare("UPDATE products SET name = CONCAT(name, ' changed') WHERE id = ?");
                $statement->execute([$config["product_id"]]);
                echo "writable:".$statement->rowCount();
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) !== 1205) {
                    throw $exception;
                }
                echo "blocked";
            }
            PHP;
        $process = new Process([PHP_BINARY, '-r', $script]);
        $process->setInput(json_encode([
            'database' => $config['database'],
            'username' => $config['username'],
            'password' => $config['password'] ?? '',
            'product_id' => $product->id,
        ], JSON_THROW_ON_ERROR))->setTimeout(15)->mustRun();

        return $process->getOutput();
    };
    $writeDuringBackup = null;
    Event::listen(DumpingDatabase::class, function () use ($concurrentWrite, &$writeDuringBackup): void {
        $writeDuringBackup = $concurrentWrite();
    });
    $writeDuringCompression = null;
    Event::listen(BackupZipWasCreated::class, function () use ($concurrentWrite, &$writeDuringCompression): void {
        $writeDuringCompression = $concurrentWrite();
    });

    $filename = app(DataBackupService::class)->create(['database', 'images', 'files'], 'Geri yükleme testi');
    expect($writeDuringBackup)->toBe('blocked');
    expect($writeDuringCompression)->toBe('writable:1');
    expect($concurrentWrite())->toBe('writable:1');
    $archivePath = $disk->path('backup/'.$filename);
    $inventory = app(BackupInventoryService::class);
    $manifest = $inventory->verifyArchive($archivePath);
    $sqlEntry = collect(array_keys($manifest['files']))->first(fn (string $entry): bool => str_starts_with($entry, 'db-dumps/'));
    $zip = new ZipArchive;
    expect($zip->open($archivePath))->toBeTrue();
    try {
        $sql = $zip->getFromName($sqlEntry);
        Product::query()->each(function (Product $item): void {
            $item->delete();
            $item->forceDelete();
        });
        $this->assertDatabaseCount('products', 0);
        Storage::disk('product_images')->assertMissing($originalPath);

        $config = config('database.connections.mysql');
        expect($config['database'])->toBe('ahmetoglu_app_02');
        $escape = fn (string $value): string => str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], $value);
        $credentials = $disk->path('restore-client.cnf');
        file_put_contents($credentials, "[client]\nhost=127.0.0.1\nport=3306\nuser=\"".$escape($config['username'])."\"\npassword=\"".$escape($config['password'] ?? '')."\"\n");
        try {
            $client = new Process([$mysql, '--defaults-extra-file='.$credentials, '--database=ahmetoglu_app_02', '--binary-mode']);
            $client->setInput($sql)->setTimeout(120)->mustRun();
        } finally {
            unlink($credentials);
        }
        DB::purge('mysql');
        foreach ($manifest['files'] as $entry => $checksum) {
            foreach (['public/images/product/' => 'product_images', 'public/images/category/' => 'category_images', 'public/documents/product/' => 'product_documents'] as $prefix => $targetDisk) {
                if (str_starts_with($entry, $prefix)) {
                    Storage::disk($targetDisk)->put(substr($entry, strlen($prefix)), $zip->getFromName($entry));
                }
            }
        }
    } finally {
        $zip->close();
    }

    $restoredProduct = Product::query()->where('uuid', $product->uuid)->sole();
    $restoredMedia = CatalogMedia::query()->where('uuid', $media->uuid)->sole();
    expect($restoredMedia->product_uuid)->toBe($restoredProduct->uuid)
        ->and($restoredMedia->getPathRelativeToRoot())->toBe($originalPath);
    $this->artisan('catalog:verify-backup', ['archive' => $archivePath, '--restored' => true])->assertExitCode(0);
    expect(Product::query()->orderBy('id')->get()->map->getAttributes()->all())->toBe($originalProducts)
        ->and(CatalogMedia::query()->orderBy('id')->get()->map->getAttributes()->all())->toBe($originalMedia);
    $originalTitle = $restoredProduct->meta_title;
    $restoredProduct->update(['meta_title' => 'Changed SEO']);
    expect(fn () => $inventory->verifyRestoredCatalog($manifest))->toThrow(RuntimeException::class, 'SEO');
    $restoredProduct->update(['meta_title' => $originalTitle]);
    $restoredMedia->setCustomProperty('alt', 'Changed alt')->save();
    expect(fn () => $inventory->verifyRestoredCatalog($manifest))->toThrow(RuntimeException::class, 'alt metinleri');
});
