<?php

use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

DevCommands::artisan('queue:work product-transfers --queue=product-transfers --timeout=1080 --tries=1', 'product-transfers');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('content:cleanup-files')->hourly()->withoutOverlapping();

Schedule::command('seo:refresh-cache')->everyFiveMinutes()->withoutOverlapping();
