<?php

use App\Jobs\ProcessProductTransfer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

uses(DatabaseMigrations::class);

test('cron işleyicisi ayrı PHP sürecinde ürün kuyruğunu tüketir', function () {
    $mysql = config('database.connections.mysql');
    expect(DB::getDatabaseName())->toBe('ahmetoglu_app_02');
    Bus::dispatch(new ProcessProductTransfer(-1));
    $this->assertDatabaseHas('jobs', ['queue' => 'product-transfers']);

    $worker = new Process([PHP_BINARY, base_path('artisan'), 'queue:hosted', 'product-transfers', '--no-interaction'], base_path(), [
        'APP_ENV' => 'testing',
        'APP_CONFIG_CACHE' => storage_path('framework/testing/hosted-queue-config.php'),
        'DB_CONNECTION' => 'mysql',
        'DB_HOST' => '127.0.0.1',
        'DB_PORT' => '3306',
        'DB_DATABASE' => 'ahmetoglu_app_02',
        'DB_USERNAME' => $mysql['username'],
        'DB_PASSWORD' => $mysql['password'] ?? '',
        'DB_URL' => '',
        'DB_SOCKET' => '',
        'DB_QUEUE_CONNECTION' => 'mysql',
        'DB_QUEUE_TABLE' => 'jobs',
        'CACHE_STORE' => 'array',
        'DB_CACHE_CONNECTION' => 'mysql',
        'DB_CACHE_LOCK_CONNECTION' => 'mysql',
        'QUEUE_CATALOG_LOCK_STORE' => 'database',
    ], timeout: 20);
    $worker->mustRun();

    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 0);
    $this->assertDatabaseCount('cache_locks', 0);
});

test('cron işleyicisi dış sınırdan kısa kuyruk rezervasyonunu reddeder', function () {
    config(['queue.connections.database.retry_after' => 75]);

    $this->artisan('queue:hosted', ['queue' => 'seo'])
        ->expectsOutput('Kuyruk rezervasyon süresi işleyicinin dış zaman sınırından uzun olmalıdır.')
        ->assertFailed();
});
