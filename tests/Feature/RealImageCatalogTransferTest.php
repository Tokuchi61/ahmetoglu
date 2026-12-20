<?php

use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductSpreadsheetExport;
use App\Services\ProductTransferService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

uses(DatabaseMigrations::class);

test('new full size product images are imported converted and preserved through both spreadsheet formats', function () {
    $count = (int) (getenv('CATALOG_REAL_IMAGE_PRODUCTS') ?: 5000);
    expect($count)->toBeGreaterThan(0)->toBeLessThanOrEqual(5000);
    $disk = Storage::fake('local');
    $images = Storage::fake('product_images');
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->actingAs($user);
    $category = Category::factory()->create(['is_active' => true]);
    $templates = [];
    foreach (['catalog-sample.webp', 'electrical-panel.webp'] as $filename) {
        $source = imagecreatefromwebp(public_path('images/home/'.$filename));
        $image = imagescale($source, 2048, 1536, IMG_BICUBIC);
        ob_start();
        imagejpeg($image, null, 92);
        $templates[] = ob_get_clean();
        unset($source, $image);
    }
    $expected = [];
    $stream = fopen($disk->path('new-images.csv'), 'w+');
    fputcsv($stream, ProductSpreadsheetExport::HEADINGS, escape: '');
    $sourceBytes = 0;
    for ($index = 1; $index <= $count; $index++) {
        $uuid = (string) Str::uuid();
        $paths = [];
        $metadata = [];
        foreach ($templates as $position => $template) {
            $path = "incoming/{$uuid}/photo-{$position}.jpg";
            $content = $template."\n{$uuid}-{$position}";
            $images->put($path, $content);
            $sourceBytes += strlen($content);
            $paths[] = $path;
            $metadata[] = ['uuid' => (string) Str::uuid(), 'checksum' => hash('sha256', $content),
                'collection' => 'gallery', 'name' => "Ürün {$index} fotoğraf {$position}",
                'alt' => "Ürün {$index} gerçek boyutlu görsel {$position}", 'order' => $position + 1];
        }
        $row = [
            'category_slug' => $category->slug,
            'product_uuid' => $uuid, 'product_code' => sprintf('PHOTO-%05d', $index), 'name' => "Fotoğraf ürünü {$index}",
            'short_description' => "Ürün {$index} kısa açıklama", 'description' => "<p>Ürün {$index} detaylı açıklama.</p>",
            'is_active' => 1, 'is_featured' => 0, 'sort_order' => $index,
            'meta_title' => "SEO {$index}", 'meta_description' => "SEO açıklama {$index}",
            'focus_keyword' => "fotoğraf {$index}", 'og_title' => "Sosyal {$index}", 'og_description' => "Sosyal açıklama {$index}",
            'og_image_alt' => "Sosyal görsel {$index}", 'canonical_url' => "https://example.test/photo/{$index}",
            'is_indexable' => 1, 'is_followable' => 1, 'use_title_suffix' => 1, 'custom_social' => 1,
            'slug' => "photo-{$index}", 'image_paths' => implode("\n", $paths),
            'media_uuids' => implode("\n", array_column($metadata, 'uuid')),
            'image_checksums' => implode("\n", array_column($metadata, 'checksum')),
            'media_metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'specifications' => '[]',
        ];
        fputcsv($stream, array_map(fn (string $heading): mixed => $row[$heading] ?? null, ProductSpreadsheetExport::HEADINGS), escape: '');
        $expected[$uuid] = ['row' => $row, 'media' => $metadata];
    }
    fclose($stream);
    $disk->makeDirectory('import');
    $disk->move('new-images.csv', 'import/new-images.csv');
    File::ensureDirectoryExists(storage_path('framework/testing'));
    $metrics = ['products' => $count, 'images' => $count * 2, 'width' => 2048, 'height' => 1536,
        'source_bytes' => $sourceBytes, 'template_bytes' => array_map(strlen(...), $templates), 'phases' => []];
    $service = app(ProductTransferService::class);
    $import = $service->queueImport($user, null, 'new-images.csv');

    $metrics['phases']['new_image_import'] = runRealImageWorker($import);

    $this->assertDatabaseCount('products', $count);
    $this->assertDatabaseCount('media', $count * 2);
    expect($metrics['phases']['new_image_import']['conversion_counts'])->toBe(['thumb' => $count * 2, 'detail' => $count * 2]);
    foreach (Product::with('media')->lazyById(100) as $product) {
        $entry = $expected[$product->uuid];
        foreach (['product_code', 'name', 'slug', ...ProductSpreadsheetExport::SEO_FIELDS] as $field) {
            expect((string) $product->getRawOriginal($field))->toBe((string) $entry['row'][$field]);
        }
        expect($product->category_id)->toBe($category->id);
        expect($product->media)->toHaveCount(2);
        foreach ($entry['media'] as $reference) {
            $media = $product->media->firstWhere('uuid', $reference['uuid']);
            expect($media)->not->toBeNull();
            expect($media->product_uuid)->toBe($product->uuid);
            expect(hash_file('sha256', $media->getPath()))->toBe($reference['checksum']);
            expect($media->getCustomProperty('alt'))->toBe($reference['alt']);
            expect($media->hasGeneratedConversion('thumb'))->toBeTrue();
            expect($media->hasGeneratedConversion('detail'))->toBeTrue();
            expect(getimagesize($media->getPath('thumb'))[0])->toBe(480);
            expect(getimagesize($media->getPath('detail'))[0])->toBe(1400);
            expect($images->files($product->id.'/'.$media->id.'/responsive-images'))->toHaveCount(2);
        }
    }
    $digest = realImageCatalogDigest();
    foreach (['xlsx', 'csv'] as $format) {
        $export = $service->queueExport($user, $format, $count, 0);
        $metrics['phases']["{$format}_export"] = runRealImageWorker($export);
        $metrics['phases']["{$format}_export"]['file_bytes'] = $disk->size($export->path);
        $filenames = [];
        foreach ($service->exportParts($export) as $index => $part) {
            $filename = "reimport-{$index}.{$format}";
            $disk->copy('export/'.$part['filename'], 'import/'.$filename);
            $filenames[] = $filename;
        }
        $imports = $service->queueImports($user, filenames: $filenames);
        $again = $imports[array_key_last($imports)];
        $metrics['phases']["{$format}_reimport"] = runRealImageWorker($again);
        expect($metrics['phases']["{$format}_reimport"]['conversion_counts'])->toBe([]);
        expect(realImageCatalogDigest())->toBe($digest);
        $this->assertDatabaseCount('media', $count * 2);
    }
    expect(DB::table('failed_jobs')->count())->toBe(0);
    File::put(storage_path("framework/testing/real-image-catalog-{$count}.json"), json_encode($metrics, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
})->skip(fn (): bool => getenv('RUN_REAL_IMAGE_BENCHMARK') !== '1', 'Gerçek görsel yük testi RUN_REAL_IMAGE_BENCHMARK=1 ile çalıştırılır.')->group('catalog-real-images');

/** @return array<string, mixed> */
function runRealImageWorker(ProductTransfer $transfer): array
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
        foreach ($settings['disks'] as $name => $root) { config(["filesystems.disks.{$name}.root" => $root]); }
        config([
            'cache.stores.file.path' => storage_path('framework/testing/cache/data'),
            'cache.stores.file.lock_path' => storage_path('framework/testing/cache/locks'),
            'excel.temporary_files.local_path' => $settings['disks']['local'].'/.excel-temp',
            'media-library.temporary_directory_path' => $settings['disks']['local'].'/.media-temp',
        ]);
        $started = []; $seconds = []; $counts = []; $start = hrtime(true);
        $jobStart = 0; $maxJobSeconds = 0; $jobCount = 0; $maxPeak = memory_get_usage(true);
        Event::listen(Illuminate\Queue\Events\JobAttempted::class, function ($event) use (&$maxPeak): void {
            $maxPeak = max($maxPeak, (int) ($event->memoryUsage * 1024 * 1024));
        });
        Event::listen(Illuminate\Queue\Events\JobProcessing::class, function () use (&$jobStart): void { $jobStart = hrtime(true); });
        Event::listen(Illuminate\Queue\Events\JobProcessed::class, function () use (&$jobStart, &$maxJobSeconds, &$jobCount): void {
            $maxJobSeconds = max($maxJobSeconds, (hrtime(true) - $jobStart) / 1e9); $jobCount++;
        });
        Event::listen(Spatie\MediaLibrary\Conversions\Events\ConversionWillStartEvent::class, function ($event) use (&$started): void {
            $started[$event->media->uuid.'/'.$event->conversion->getName()] = hrtime(true);
        });
        Event::listen(Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent::class, function ($event) use (&$started, &$seconds, &$counts, &$start, $settings): void {
            $name = $event->conversion->getName(); $key = $event->media->uuid.'/'.$name;
            $seconds[$name] = ($seconds[$name] ?? 0) + (hrtime(true) - $started[$key]) / 1e9;
            $counts[$name] = ($counts[$name] ?? 0) + 1; unset($started[$key]);
            if (array_sum($counts) % 20 === 0) {
                file_put_contents($settings['heartbeat'], json_encode([
                    'seconds' => round((hrtime(true) - $start) / 1e9, 3), 'peak_bytes' => memory_get_peak_usage(true),
                    'conversion_seconds' => $seconds, 'conversion_counts' => $counts,
                ], JSON_THROW_ON_ERROR));
            }
        });
        DB::connection()->disableQueryLog(); gc_collect_cycles(); memory_reset_peak_usage();
        $start = hrtime(true);
        $exit = Artisan::call('queue:work', ['connection' => $settings['queue'], '--queue' => $settings['queue'], '--stop-when-empty' => true, '--sleep' => 0, '--memory' => 256, '--tries' => 3, '--timeout' => 120]);
        echo json_encode(['exit' => $exit, 'seconds' => round((hrtime(true) - $start) / 1e9, 3),
            'peak_bytes' => max($maxPeak, memory_get_peak_usage(true)), 'final_bytes' => memory_get_usage(true),
            'image_driver' => config('media-library.image_driver'), 'conversion_seconds' => $seconds,
            'conversion_counts' => $counts, 'job_count' => $jobCount,
            'max_job_seconds' => $maxJobSeconds], JSON_THROW_ON_ERROR);
        PHP;
    $mysql = config('database.connections.mysql');
    $environment = [
        'APP_ENV' => 'testing', 'APP_URL' => 'http://localhost', 'DB_CONNECTION' => 'mysql',
        'DB_DATABASE' => 'ahmetoglu_app_02', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306',
        'DB_USERNAME' => $mysql['username'], 'DB_PASSWORD' => $mysql['password'] ?? '', 'DB_URL' => '', 'DB_SOCKET' => '',
        'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'SESSION_DRIVER' => 'array',
        'APP_CONFIG_CACHE' => storage_path('framework/testing/uncached-config.php'),
    ];
    $makeWorker = function (string $queue, int $number) use ($script, $mysql, $transfer, $environment): Process {
        $heartbeat = storage_path("framework/testing/real-image-active-{$transfer->id}-{$queue}-{$number}.json");
        File::delete($heartbeat);
        $process = new Process([PHP_BINARY, '-d', 'memory_limit=512M', '-r', $script], base_path(), $environment);

        return $process->setInput(json_encode(['mysql' => $mysql, 'heartbeat' => $heartbeat, 'queue' => $queue, 'disks' => [
            'local' => Storage::disk('local')->path(''), 'product_images' => Storage::disk('product_images')->path(''),
        ]], JSON_THROW_ON_ERROR))->setTimeout(6000);
    };
    $process = $makeWorker('product-transfers', 0);
    $process->mustRun();
    $metrics = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    $metrics['row_seconds'] = $metrics['seconds'];
    $metrics['media_wall_seconds'] = 0;
    $metrics['media_workers'] = [];
    if ($transfer->fresh()->media_total > $transfer->fresh()->media_processed + $transfer->fresh()->media_failed) {
        $workers = [];
        $start = hrtime(true);
        $workerCount = min(8, (int) $transfer->fresh()->media_total);
        for ($number = 0; $number < $workerCount; $number++) {
            $worker = $makeWorker('product-media', $number);
            $worker->start();
            $workers[] = $worker;
        }
        File::put(storage_path('framework/testing/real-image-workers.json'), json_encode(array_map(fn (Process $worker): ?int => $worker->getPid(), $workers), JSON_THROW_ON_ERROR));
        foreach ($workers as $worker) {
            $worker->wait();
            expect($worker->isSuccessful())->toBeTrue();
            $sample = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            $metrics['media_workers'][] = $sample;
            $metrics['peak_bytes'] = max($metrics['peak_bytes'], $sample['peak_bytes']);
            $metrics['max_job_seconds'] = max($metrics['max_job_seconds'], $sample['max_job_seconds']);
            $metrics['job_count'] += $sample['job_count'];
            foreach ($sample['conversion_counts'] as $name => $value) {
                $metrics['conversion_counts'][$name] = ($metrics['conversion_counts'][$name] ?? 0) + $value;
                $metrics['conversion_seconds'][$name] = ($metrics['conversion_seconds'][$name] ?? 0) + $sample['conversion_seconds'][$name];
            }
        }
        $metrics['media_wall_seconds'] = round((hrtime(true) - $start) / 1e9, 3);
        $metrics['seconds'] += $metrics['media_wall_seconds'];
    }
    expect($metrics['max_job_seconds'])->toBeLessThan(120);
    expect($metrics['peak_bytes'])->toBeLessThan(512 * 1024 * 1024);
    File::put(storage_path("framework/testing/real-image-{$transfer->id}-{$transfer->direction}.json"), json_encode($metrics, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    expect($transfer->fresh()->status)->toBe('completed');
    expect($transfer->fresh()->row_errors ?? [])->toBe([]);
    expect($transfer->fresh()->progress())->toBe(100);

    return $metrics;
}

function realImageCatalogDigest(): string
{
    $hash = hash_init('sha256');
    foreach (Product::with('media')->lazyById(100) as $product) {
        hash_update($hash, json_encode([$product->uuid, $product->only($product->getFillable()), $product->media->sortBy('uuid')->map(fn (CatalogMedia $media): array => [
            $media->uuid, $media->product_uuid, $media->getPathRelativeToRoot(), $media->getCustomProperty('alt'),
            hash_file('sha256', $media->getPath()), hash_file('sha256', $media->getPath('thumb')), hash_file('sha256', $media->getPath('detail')),
        ])->values()->all()], JSON_THROW_ON_ERROR));
    }

    return hash_final($hash);
}
