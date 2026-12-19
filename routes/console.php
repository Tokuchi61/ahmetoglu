<?php

use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

DevCommands::artisan('queue:work product-transfers --queue=product-transfers --timeout=120 --tries=3', 'product-transfers');
foreach (range(1, max(1, min(8, config('queue.product_media_workers')))) as $worker) {
    DevCommands::artisan('queue:work product-media --queue=product-media --timeout=120 --tries=3', 'product-media-'.$worker);
}

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('content:cleanup-files')->hourly()->withoutOverlapping();

Schedule::command('seo:refresh-cache')->everyFiveMinutes()->withoutOverlapping();
