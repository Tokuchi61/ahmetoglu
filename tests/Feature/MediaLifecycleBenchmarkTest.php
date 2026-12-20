<?php

use App\Models\CatalogMedia;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

uses(DatabaseMigrations::class);

function mediaLifecycleWorker(Product $product, string $source, string $mode = 'upload', string $collection = 'gallery'): Process
{
    $script = <<<'PHP'
    $settings = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    config(['database.connections' => ['mysql' => $settings['mysql']], 'database.default' => 'mysql']);
    if (!$app->environment('testing') || DB::connection()->scalar('SELECT DATABASE()') !== 'ahmetoglu_app_02' || $settings['mysql']['host'] !== '127.0.0.1') {
        throw new RuntimeException('Unsafe media worker environment.');
    }
    foreach ($settings['disks'] as $name => $root) { config(["filesystems.disks.{$name}.root" => $root]); }
    config(['cache.stores.file.path' => storage_path('framework/testing/cache/data'), 'cache.stores.file.lock_path' => storage_path('framework/testing/cache/locks')]);
    $product = App\Models\Product::findOrFail($settings['product']);
    if (str_starts_with($settings['mode'], 'interrupt')) {
        config(['media-library.defer_import_conversions' => true]);
        DB::beginTransaction();
        if ($settings['mode'] === 'interrupt-delete') {
            $media = $product->getFirstMedia('gallery');
            $media->delete();
            DB::connection()->getPdo()->commit();
        } else {
            $media = $product->addMedia($settings['source'])->usingFileName('kaynak.png')->preservingOriginal()->toMediaCollection('gallery');
        }
        echo json_encode(['ready' => true, 'path' => $media->getPathRelativeToRoot(), 'uuid' => $media->uuid]).PHP_EOL;
        fflush(STDOUT);
        while (true) { usleep(100000); }
    }
    $starts = $conversions = [];
    Event::listen(Spatie\MediaLibrary\Conversions\Events\ConversionWillStartEvent::class, function ($event) use (&$starts): void { $starts[$event->conversion->getName()] = hrtime(true); });
    Event::listen(Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent::class, function ($event) use (&$starts, &$conversions): void { $conversions[$event->conversion->getName()] = (hrtime(true) - $starts[$event->conversion->getName()]) / 1e6; });
    memory_reset_peak_usage();
    $cpu = getrusage(); $start = hrtime(true);
    $media = $product->addMedia($settings['source'])->preservingOriginal()->toMediaCollection($settings['collection']);
    $after = getrusage();
    $cpuMs = (($after['ru_utime.tv_sec'] - $cpu['ru_utime.tv_sec']) + ($after['ru_stime.tv_sec'] - $cpu['ru_stime.tv_sec'])) * 1000
        + (($after['ru_utime.tv_usec'] - $cpu['ru_utime.tv_usec']) + ($after['ru_stime.tv_usec'] - $cpu['ru_stime.tv_usec'])) / 1000;
    preg_match('/VmHWM:\s+(\d+)\s+kB/', file_get_contents('/proc/self/status'), $rss);
    echo json_encode(['milliseconds' => (hrtime(true) - $start) / 1e6, 'cpu_ms' => $cpuMs, 'peak_bytes' => memory_get_peak_usage(true), 'max_rss_kib' => (int) $rss[1], 'conversions_ms' => $conversions, 'uuid' => $media->uuid, 'checksum' => $media->original_checksum], JSON_THROW_ON_ERROR);
    PHP;
    $mysql = config('database.connections.mysql');
    $process = new Process([PHP_BINARY, '-d', 'memory_limit=256M', '-r', $script], base_path(), [
        'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306',
        'DB_DATABASE' => 'ahmetoglu_app_02', 'DB_USERNAME' => $mysql['username'], 'DB_PASSWORD' => $mysql['password'],
        'DB_URL' => '', 'DB_SOCKET' => '', 'APP_CONFIG_CACHE' => storage_path('framework/testing/uncached-config.php'),
        'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'SESSION_DRIVER' => 'array',
    ]);

    return $process->setInput(json_encode(['mysql' => $mysql, 'product' => $product->id, 'source' => $source, 'mode' => $mode, 'collection' => $collection,
        'disks' => collect(['local', 'product_images', 'public'])->mapWithKeys(fn (string $disk): array => [$disk => Storage::disk($disk)->path('')])->all()], JSON_THROW_ON_ERROR))->setTimeout(120);
}

test('kesilen yükleme ve commit sonrası kesilen silme kalıcı günlükten kurtarılır', function (string $mode) {
    Storage::fake('local');
    $disk = Storage::fake('product_images');
    Storage::fake('public');
    $product = Product::factory()->create();
    $source = UploadedFile::fake()->image('kaynak.png');
    if ($mode === 'interrupt-delete') {
        $product->addMedia($source)->preservingOriginal()->toMediaCollection('gallery');
    }
    $process = mediaLifecycleWorker($product, $source->getPathname(), $mode);
    $process->start();
    try {
        $ready = $process->waitUntil(fn (string $type, string $buffer): bool => str_contains($buffer, '"ready":true'));
        expect($ready)->toBeTrue($process->getErrorOutput());
        $data = json_decode(trim($process->getOutput()), true, flags: JSON_THROW_ON_ERROR);
    } finally {
        $process->stop(0);
    }
    $disk->assertExists($data['path']);
    $this->assertDatabaseCount('media', 0);
    $this->artisan('catalog:media-reconcile', ['--grace-hours' => 0])->assertSuccessful();
    $disk->assertMissing($data['path']);
    expect(Storage::disk('local')->files('media-lifecycle'))->toBe([])->and(is_file($source->getPathname()))->toBeTrue();
})->with(['interrupt-upload', 'interrupt-delete']);

test('gerçek boyutlu görsel eşzamanlılık listeleme ve toplu temizlik kapasitesi ölçülür', function () {
    Storage::fake('local');
    $disk = Storage::fake('product_images');
    Storage::fake('public');
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $source = imagecreatefromwebp(public_path('images/home/electrical-panel.webp'));
    $metrics = ['php' => PHP_VERSION, 'driver' => config('media-library.image_driver'), 'uploads' => [], 'concurrent' => []];
    foreach (['jpg', 'png', 'webp', 'large.jpg'] as $format) {
        $large = $format === 'large.jpg';
        $image = imagescale($source, $large ? 4000 : 2048, $large ? 3000 : 1536, IMG_BICUBIC);
        $filename = 'source.'.$format;
        $path = Storage::disk('local')->path($filename);
        match ($format) {
            'png' => imagepng($image, $path, 6), 'webp' => imagewebp($image, $path, 90), default => imagejpeg($image, $path, 92)
        };
        unset($image);
        $worker = mediaLifecycleWorker($product, $path)->mustRun();
        $sample = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        $sample['source_bytes'] = filesize($path);
        $sample['pixels'] = $large ? '4000x3000' : '2048x1536';
        expect($sample['peak_bytes'])->toBeLessThan(256 * 1024 * 1024);
        $media = CatalogMedia::where('uuid', $sample['uuid'])->firstOrFail();
        expect($media->original_checksum)->toBe(hash_file('sha256', $path))->and($media->hasGeneratedConversion('thumb'))->toBeTrue()->and($media->hasGeneratedConversion('detail'))->toBeTrue();
        $thumbnail = getimagesize($disk->path($media->getPathRelativeToRoot('thumb')));
        expect($thumbnail['mime'])->toBe('image/webp')->and($thumbnail[0])->toBeLessThanOrEqual(480)->and($thumbnail[1])->toBeLessThanOrEqual(480);
        $metrics['uploads'][$format] = $sample;
    }
    unset($source);
    foreach (['gallery', 'social_image'] as $collection) {
        $workers = [];
        $start = hrtime(true);
        foreach (range(1, 3) as $index) {
            $workers[] = $worker = mediaLifecycleWorker($product, Storage::disk('local')->path('source.jpg'), collection: $collection);
            $worker->start();
        }
        foreach ($workers as $worker) {
            $worker->wait();
            expect($worker->isSuccessful())->toBeTrue($worker->getErrorOutput());
            $metrics['concurrent'][$collection]['workers'][] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        }
        $metrics['concurrent'][$collection]['wall_ms'] = (hrtime(true) - $start) / 1e6;
    }
    expect($product->fresh()->getMedia('gallery'))->toHaveCount(7)->and($product->fresh()->getMedia('social_image'))->toHaveCount(1);
    $workers = [];
    $start = hrtime(true);
    foreach (Product::factory()->count(3)->create(['category_id' => $category->id, 'is_active' => true]) as $other) {
        $workers[] = $worker = mediaLifecycleWorker($other, Storage::disk('local')->path('source.jpg'));
        $worker->start();
    }
    foreach ($workers as $worker) {
        $worker->wait();
        expect($worker->isSuccessful())->toBeTrue($worker->getErrorOutput());
        $metrics['concurrent']['independent']['workers'][] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }
    $metrics['concurrent']['independent']['wall_ms'] = (hrtime(true) - $start) / 1e6;
    config(['media-library.defer_import_conversions' => true]);
    $small = UploadedFile::fake()->image('liste.png', 16, 16);
    DB::transaction(function () use ($category, $small): void {
        foreach (range(1, 1000) as $index) {
            Product::factory()->create(['category_id' => $category->id, 'is_active' => true])->addMedia($small)->preservingOriginal()->toMediaCollection('gallery');
        }
    });
    config(['media-library.defer_import_conversions' => false]);
    $queries = 0;
    DB::listen(function () use (&$queries): void {
        $queries++;
    });
    $start = hrtime(true);
    $this->get(route('product.index'))->assertOk();
    $metrics['listing'] = ['milliseconds' => (hrtime(true) - $start) / 1e6, 'queries' => $queries, 'media_records' => CatalogMedia::count()];
    expect($queries)->toBeLessThan(40);
    $batch = CatalogMedia::query()->where('model_id', '!=', $product->id)->limit(200)->get();
    $start = hrtime(true);
    DB::transaction(fn () => $batch->each->delete());
    $metrics['cleanup'] = ['count' => 200, 'milliseconds' => (hrtime(true) - $start) / 1e6];
    foreach ($batch as $media) {
        $disk->assertMissing($media->getPathRelativeToRoot());
    }
    expect(Storage::disk('local')->files('media-lifecycle'))->toBe([]);
    File::put(storage_path('framework/testing/media-lifecycle-benchmark.json'), json_encode($metrics, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
});
