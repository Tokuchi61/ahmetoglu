<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductTransferService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

uses(DatabaseMigrations::class);

test('5000 products preserve UUIDs images alt texts and SEO within the isolated worker memory budget', function (string $format) {
    Storage::fake('local');
    Storage::fake('product_images');
    config(['media-library.image_generators' => []]);
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->actingAs($user);
    $category = Category::factory()->create();
    DB::transaction(function () use ($category): void {
        $image = imagecreatetruecolor(16, 16);
        $previous = null;
        for ($index = 1; $index <= 5000; $index++) {
            $product = Product::factory()->create([
                'product_code' => sprintf('LOAD-%05d', $index), 'name' => "Yük testi ürünü {$index}",
                'short_description' => "{$index} numaralı ürünün kısa açıklaması.",
                'description' => "<h2>Ürün {$index}</h2><p>Türkçe açıklama: bağlantı, ölçü, güç ve kullanım bilgileri.</p>",
                'is_active' => $index % 3 !== 0, 'is_featured' => $index % 5 === 0, 'sort_order' => $index,
                'meta_title' => "SEO başlığı {$index}", 'meta_description' => "{$index} için arama motoru açıklaması.",
                'focus_keyword' => "anahtar {$index}", 'og_title' => "Sosyal başlık {$index}",
                'og_description' => "Sosyal açıklama {$index}", 'og_image_alt' => "Sosyal görsel alt metni {$index}",
                'canonical_url' => "https://example.test/urun/{$index}", 'is_indexable' => $index % 2,
                'is_followable' => $index % 2, 'use_title_suffix' => $index % 2 === 0, 'custom_social' => true,
            ]);
            $product->categories()->attach($category);
            $product->specifications()->create(['name' => 'Model', 'value' => "Model {$index}", 'sort_order' => 1]);
            if ($previous !== null) {
                $product->relatedProducts()->attach($previous);
            }
            $previous = $product->id;
            imagefill($image, 0, 0, imagecolorallocate($image, $index % 256, intdiv($index, 256), 80));
            ob_start();
            imagepng($image);
            $product->addMediaFromString(ob_get_clean())->usingFileName("image-{$index}.png")
                ->withCustomProperties(['alt' => "Ürün {$index} görsel alt metni"])->toMediaCollection('gallery');
        }
    });
    $expected = largeCatalogDigest();
    $service = app(ProductTransferService::class);
    $export = $service->queueExport($user, $format, 5000, 0);

    $exportMetrics = runMeasuredCatalogWorker($export);

    Storage::disk('local')->assertExists($export->path);
    $fileBytes = Storage::disk('local')->size($export->path);
    Storage::disk('local')->copy($export->path, "import/large.{$format}");
    DB::table('products')->update([
        'meta_title' => 'Changed', 'meta_description' => 'Changed', 'focus_keyword' => 'Changed',
        'og_title' => 'Changed', 'og_description' => 'Changed', 'og_image_alt' => 'Changed',
        'canonical_url' => 'https://example.test/changed', 'is_indexable' => 0, 'is_followable' => 0,
        'use_title_suffix' => false, 'custom_social' => false,
    ]);
    DB::table('media')->update(['custom_properties' => json_encode(['alt' => 'Changed'], JSON_THROW_ON_ERROR)]);
    DB::table('product_attributes')->delete();
    DB::table('related_products')->delete();
    expect(largeCatalogDigest())->not->toBe($expected);
    $import = $service->queueImport($user, null, "large.{$format}");

    $importMetrics = runMeasuredCatalogWorker($import);

    expect(largeCatalogDigest())->toBe($expected);
    $this->assertDatabaseCount('products', 5000);
    $this->assertDatabaseCount('media', 5000);
    expect(DB::table('products')->distinct()->count('uuid'))->toBe(5000);
    expect(DB::table('media')->distinct()->count('uuid'))->toBe(5000);
    expect(DB::table('jobs')->count())->toBe(0);
    expect(DB::table('failed_jobs')->count())->toBe(0);
    Storage::disk('local')->assertMissing($import->path);
    $metrics = ['format' => $format, 'products' => 5000, 'media' => 5000, 'file_bytes' => $fileBytes,
        'export' => $exportMetrics, 'import' => $importMetrics];
    File::ensureDirectoryExists(storage_path('framework/testing'));
    File::put(storage_path("framework/testing/large-catalog-{$format}.json"), json_encode($metrics, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
})->with(['xlsx', 'csv'])->group('catalog-performance');

/** @return array<string, mixed> */
function runMeasuredCatalogWorker(ProductTransfer $transfer): array
{
    $script = <<<'PHP'
        $settings = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
        if ($settings['mysql']['database'] !== 'ahmetoglu_app_02' || $settings['mysql']['host'] !== '127.0.0.1') {
            throw new RuntimeException('Unsafe test database.');
        }
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        config(['database.connections' => ['mysql' => $settings['mysql']], 'database.default' => 'mysql']);
        if (! $app->environment('testing') || DB::connection()->scalar('SELECT DATABASE()') !== 'ahmetoglu_app_02') {
            throw new RuntimeException('Unsafe worker environment.');
        }
        foreach ($settings['disks'] as $name => $root) {
            config(["filesystems.disks.{$name}.root" => $root]);
        }
        config([
            'cache.stores.file.path' => storage_path('framework/testing/cache/data'),
            'cache.stores.file.lock_path' => storage_path('framework/testing/cache/locks'),
            'excel.temporary_files.local_path' => $settings['disks']['local'].'/.excel-temp',
            'media-library.image_generators' => [],
        ]);
        $progress = [];
        App\Models\ProductTransfer::updated(function ($transfer) use (&$progress): void {
            if ($transfer->processed_rows > 0 && $transfer->processed_rows % 25 === 0 && end($progress) !== $transfer->processed_rows) {
                $progress[] = $transfer->processed_rows;
            }
        });
        DB::connection()->disableQueryLog();
        gc_collect_cycles();
        memory_reset_peak_usage();
        $baseline = memory_get_usage(true);
        $maxPeak = $baseline;
        Event::listen(Illuminate\Queue\Events\JobAttempted::class, function ($event) use (&$maxPeak): void {
            $maxPeak = max($maxPeak, (int) ($event->memoryUsage * 1024 * 1024));
        });
        $start = hrtime(true);
        $exit = Artisan::call('queue:work', [
            'connection' => 'product-transfers', '--queue' => 'product-transfers,product-media', '--stop-when-empty' => true,
            '--sleep' => 0, '--timeout' => 1080, '--tries' => 1,
        ]);
        echo json_encode([
            'exit' => $exit, 'seconds' => round((hrtime(true) - $start) / 1e9, 3),
            'baseline_bytes' => $baseline, 'peak_bytes' => max($maxPeak, memory_get_peak_usage(true)),
            'final_bytes' => memory_get_usage(true), 'memory_limit' => ini_get('memory_limit'), 'progress' => $progress,
        ], JSON_THROW_ON_ERROR);
        PHP;
    $mysql = config('database.connections.mysql');
    $process = new Process([PHP_BINARY, '-d', 'memory_limit=256M', '-r', $script], base_path(), [
        'APP_ENV' => 'testing', 'APP_URL' => 'http://localhost', 'DB_CONNECTION' => 'mysql',
        'DB_DATABASE' => 'ahmetoglu_app_02', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306',
        'DB_USERNAME' => $mysql['username'], 'DB_PASSWORD' => $mysql['password'] ?? '', 'DB_URL' => '', 'DB_SOCKET' => '',
        'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'SESSION_DRIVER' => 'array',
        'APP_CONFIG_CACHE' => storage_path('framework/testing/uncached-config.php'),
    ]);
    $process->setInput(json_encode(['mysql' => $mysql, 'disks' => [
        'local' => Storage::disk('local')->path(''), 'product_images' => Storage::disk('product_images')->path(''),
    ]], JSON_THROW_ON_ERROR))->setTimeout(1100)->mustRun();
    $metrics = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    File::ensureDirectoryExists(storage_path('framework/testing'));
    File::put(storage_path("framework/testing/large-catalog-{$transfer->format}-{$transfer->direction}.json"), json_encode($metrics, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    expect($metrics['exit'])->toBe(0);
    expect($metrics['peak_bytes'])->toBeLessThan(256 * 1024 * 1024);
    expect($metrics['final_bytes'])->toBeLessThan(128 * 1024 * 1024);
    expect($metrics['seconds'])->toBeLessThan(1080);
    $previous = 0;
    foreach ($metrics['progress'] as $processed) {
        expect($processed)->toBeGreaterThan($previous)->toBeLessThanOrEqual($previous + 200);
        $previous = $processed;
    }
    expect($previous)->toBe(5000);
    expect($transfer->fresh()->status)->toBe('completed');
    expect($transfer->fresh()->row_errors ?? [])->toBe([]);
    expect($transfer->fresh()->progress())->toBe(100);

    return $metrics;
}

function largeCatalogDigest(): string
{
    $digest = hash_init('sha256');
    foreach (Product::with(['media', 'categories', 'specifications', 'relatedProducts'])->lazyById(200) as $product) {
        $entry = ['uuid' => $product->uuid, 'fields' => $product->only($product->getFillable()),
            'categories' => $product->categories->pluck('id')->sort()->values()->all(),
            'specifications' => $product->specifications->map->only(['name', 'value', 'sort_order'])->all(),
            'related' => $product->relatedProducts->pluck('uuid')->sort()->values()->all(),
            'media' => $product->media->sortBy('uuid')->map(fn ($media): array => [
                'uuid' => $media->uuid, 'owner' => $media->product_uuid, 'path' => $media->getPathRelativeToRoot(),
                'collection' => $media->collection_name, 'name' => $media->name, 'order' => $media->order_column,
                'properties' => $media->custom_properties, 'checksum' => hash_file('sha256', $media->getPath()),
            ])->values()->all()];
        hash_update($digest, json_encode($entry, JSON_THROW_ON_ERROR));
    }

    return hash_final($digest);
}
