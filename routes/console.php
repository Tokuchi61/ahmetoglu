<?php

use Dotenv\Dotenv;
use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

DevCommands::artisan('queue:work manual-backups --queue=manual-backups --timeout=900', 'manual-backups');

Artisan::command('app:ensure-key', function (): int {
    if (filled(config('app.key'))) {
        return 0;
    }
    if (app()->configurationIsCached()) {
        $this->error('Önce yapılandırma önbelleğini temizleyin.');

        return 1;
    }

    $path = app()->environmentFilePath();
    if (is_file($path) && filled(Dotenv::parse(file_get_contents($path))['APP_KEY'] ?? null)) {
        $this->error('Ortam dosyasında anahtar var. Üst ortamın boş APP_KEY değerini kaldırın.');

        return 1;
    }

    return $this->call('key:generate', ['--force' => true]);
})->purpose('Uygulama anahtarını yalnızca boşsa üretir.');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('seo:refresh-cache')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('catalog:media-reconcile')->everyFiveMinutes()->withoutOverlapping();

if (config('queue.hosted_workers')) {
    foreach (['seo'] as $queue) {
        Schedule::command('queue:hosted '.$queue)->everyMinute()->runInBackground();
    }
}
